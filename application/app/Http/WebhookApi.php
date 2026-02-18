<?php

declare(strict_types=1);

namespace App\Http;

use App\Infrastructure\Controller\Pagamento as PagamentoController;
use App\Domain\Entity\Pagamento\RepositorioInterface as PagamentoRepositorio;
use App\Exception\DomainHttpException;

use Throwable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class WebhookApi
{
    public function __construct(
        public readonly PagamentoController  $controller,
        public readonly PagamentoRepositorio $repositorio,
    ) {}

    /**
     * Recebe notificações do Mercado Pago.
     * A validação de assinatura HMAC é feita pelo WebhookHmacMiddleware.
     * Deve sempre responder HTTP 200 dentro de 22 segundos.
     */
    public function handle(Request $req)
    {
        try {
            $payload = $req->all();

            Log::info('Webhook Mercado Pago recebido', $payload);

            // O payload do MP para pagamentos tem: type=payment, data.id=payment_id, action
            if (($payload['type'] ?? '') !== 'payment') {
                return response()->json(['ok' => true, 'msg' => 'Evento ignorado'], Response::HTTP_OK);
            }

            $mercadopagoId = (string) ($payload['data']['id'] ?? '');
            $action        = $payload['action'] ?? 'payment.updated';

            if (empty($mercadopagoId)) {
                return response()->json(['err' => true, 'msg' => 'ID do pagamento ausente'], Response::HTTP_OK);
            }

            $this->controller->useRepositorio($this->repositorio)->processarWebhook($mercadopagoId, $action);
        } catch (DomainHttpException $err) {
            Log::error('Erro ao processar webhook MP', ['msg' => $err->getMessage()]);
            // Retornar 200 mesmo em erro para evitar reenvio infinito pelo MP
            return response()->json(['err' => true, 'msg' => $err->getMessage()], Response::HTTP_OK);
        } catch (Throwable $err) {
            Log::error('Erro inesperado no webhook MP', ['msg' => $err->getMessage()]);
            return response()->json(['err' => true, 'msg' => $err->getMessage()], Response::HTTP_OK);
        }

        return response()->json(['ok' => true], Response::HTTP_OK);
    }
}
