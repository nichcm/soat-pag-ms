<?php

namespace App\Console\Commands;

use Exception;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Message\AMQPMessage;

use App\Infrastructure\Controller\Pagamento as PagamentoController;
use App\Infrastructure\Repositories\PagamentoMongoRepository;
use App\Models\PagamentoModel;

class MessageBrokerConsumeOrdemFinalizadaQueue extends Command
{
    protected $signature = 'broker:consume-ordem-finalizada';

    protected $description = 'Consome a fila ordem_finalizada_q para iniciar pagamentos';

    public function handle()
    {
        $connection = new AMQPStreamConnection(
            config('queue.connections.rabbitmq.hosts.0.host'),
            config('queue.connections.rabbitmq.hosts.0.port'),
            config('queue.connections.rabbitmq.hosts.0.user'),
            config('queue.connections.rabbitmq.hosts.0.password')
        );

        $channel = $connection->channel();

        $queueEntrada = 'ordem_finalizada_q';

        $channel->queue_declare(queue: $queueEntrada, passive: false, durable: true, exclusive: false, auto_delete: false);
        $channel->exchange_declare(exchange: 'soat-exchange', type: 'direct', passive: false, durable: true, auto_delete: false);
        $channel->queue_bind(queue: $queueEntrada, exchange: 'soat-exchange', routing_key: $queueEntrada);

        // Declarar filas de saída
        foreach (['pagamento_aprovado_q', 'pagamento_rejeitado_q'] as $queueSaida) {
            $channel->queue_declare(queue: $queueSaida, passive: false, durable: true, exclusive: false, auto_delete: false);
            $channel->queue_bind(queue: $queueSaida, exchange: 'soat-exchange', routing_key: $queueSaida);
        }

        $this->info("Aguardando mensagens em [{$queueEntrada}]");

        $callback = function (AMQPMessage $msg) use ($channel) {
            $payload = json_decode($msg->body, true);

            Log::info('Mensagem de ordem finalizada recebida', $payload);

            try {
                // Payload esperado: { ordem_uuid, valor, metodo_pagamento, payer_email, parcelas? }
                $repositorio = new PagamentoMongoRepository(new PagamentoModel());
                $controller  = new PagamentoController();

                $pagamento = $controller->useRepositorio($repositorio)->criar(
                    ordemUuid:       $payload['ordem_uuid'],
                    valor:           $payload['valor'],
                    metodoPagamento: $payload['metodo_pagamento'],
                    payerEmail:      $payload['payer_email'],
                    parcelas:        $payload['parcelas'] ?? 1,
                );

                $filaRetorno = $pagamento['status'] === 'aprovado' ? 'pagamento_aprovado_q' : 'pagamento_rejeitado_q';

                $message = new AMQPMessage(json_encode([
                    'ordem_uuid'  => $payload['ordem_uuid'],
                    'pagamento'   => $pagamento,
                ]), [
                    'content_type'  => 'application/json',
                    'delivery_mode' => AMQPMessage::DELIVERY_MODE_PERSISTENT,
                ]);

                $channel->basic_publish(msg: $message, exchange: 'soat-exchange', routing_key: $filaRetorno);

                $msg->ack();

                Log::info('Pagamento processado via fila', ['fila_retorno' => $filaRetorno]);
            } catch (Exception $e) {
                Log::error('Erro ao processar mensagem de ordem finalizada', [
                    'error'   => $e->getMessage(),
                    'payload' => $payload,
                ]);

                $msg->nack(false, false); // NACK sem requeue
            }
        };

        $channel->basic_qos(prefetch_size: null, prefetch_count: 1, a_global: false);
        $channel->basic_consume(queue: $queueEntrada, consumer_tag: '', no_local: false, no_ack: false, exclusive: false, nowait: false, callback: $callback);

        while ($channel->is_consuming()) {
            $channel->wait();
        }

        $channel->close();
        $connection->close();
    }
}
