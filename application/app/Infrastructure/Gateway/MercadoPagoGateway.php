<?php

declare(strict_types=1);

namespace App\Infrastructure\Gateway;

use App\Infrastructure\Service\MercadoPagoService;
use App\Domain\Entity\Pagamento\Entidade;

class MercadoPagoGateway
{
    public function __construct(private readonly MercadoPagoService $service) {}

    /**
     * Envia requisição de pagamento ao Mercado Pago e retorna os dados para atualizar a entidade.
     */
    public function cobrar(Entidade $entidade): array
    {
        $valorEmReais = $entidade->valor / 100;

        return $this->service->criarPagamento([
            'transaction_amount' => $valorEmReais,
            'description'        => "Pagamento da ordem {$entidade->ordemUuid}",
            'payment_method_id'  => $entidade->metodoPagamento,
            'payer_email'        => $entidade->payerEmail,
            'external_reference' => $entidade->referenciaExterna ?? $entidade->ordemUuid,
        ]);
    }

    /**
     * Consulta status de um pagamento existente no MP.
     */
    public function consultar(string $mercadopagoId): array
    {
        return $this->service->consultarPagamento($mercadopagoId);
    }

    /**
     * Solicita estorno de um pagamento aprovado.
     */
    public function estornar(string $mercadopagoId): array
    {
        return $this->service->processarEstorno($mercadopagoId);
    }
}
