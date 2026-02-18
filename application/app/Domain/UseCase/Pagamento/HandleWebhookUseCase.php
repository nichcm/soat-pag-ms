<?php

declare(strict_types=1);

namespace App\Domain\UseCase\Pagamento;

use App\Domain\Entity\Pagamento\Entidade;
use App\Infrastructure\Gateway\PagamentoGateway;
use App\Infrastructure\Gateway\MercadoPagoGateway;
use Illuminate\Support\Facades\Log;

class HandleWebhookUseCase
{
    public function __construct(
        public string $mercadopagoId,
        public string $action, // "payment.created", "payment.updated"
    ) {}

    public function exec(PagamentoGateway $gateway, MercadoPagoGateway $mpGateway): ?Entidade
    {
        // Consultar o status real no MP (nunca confiar só no payload do webhook)
        $dadosMp = $mpGateway->consultar($this->mercadopagoId);

        // Localizar o pagamento no banco pelo ID do MP
        $entidade = $gateway->encontrarPorIdentificadorUnico($this->mercadopagoId, 'mercadopago_id');

        if (!$entidade instanceof Entidade) {
            Log::warning('Webhook recebido para pagamento não encontrado', [
                'mercadopago_id' => $this->mercadopagoId,
                'action'         => $this->action,
            ]);
            return null;
        }

        // Mapear status do MP para status interno
        $novoStatus = match ($dadosMp['status']) {
            'approved'   => Entidade::STATUS_APROVADO,
            'rejected'   => Entidade::STATUS_REJEITADO,
            'cancelled'  => Entidade::STATUS_CANCELADO,
            'in_process' => Entidade::STATUS_EM_ANALISE,
            'refunded'   => Entidade::STATUS_ESTORNADO,
            default      => $entidade->status, // mantém status atual se desconhecido
        };

        if ($entidade->status === $novoStatus) {
            return $entidade; // Nenhuma mudança necessária
        }

        // Atualizar status
        $entidade->status        = $novoStatus;
        $entidade->statusDetalhe = $dadosMp['status_detalhe'] ?? $entidade->statusDetalhe;

        $gateway->atualizar($entidade->uuid, $entidade->toUpdateDataArray());

        Log::info('Status de pagamento atualizado via webhook', [
            'uuid'           => $entidade->uuid,
            'mercadopago_id' => $this->mercadopagoId,
            'novo_status'    => $novoStatus,
        ]);

        return $entidade;
    }
}
