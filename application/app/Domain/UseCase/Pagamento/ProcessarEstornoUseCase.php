<?php

declare(strict_types=1);

namespace App\Domain\UseCase\Pagamento;

use App\Domain\Entity\Pagamento\Entidade;
use App\Infrastructure\Gateway\PagamentoGateway;
use App\Infrastructure\Gateway\MercadoPagoGateway;
use App\Exception\DomainHttpException;

class ProcessarEstornoUseCase
{
    public function __construct(public string $uuid) {}

    public function exec(PagamentoGateway $gateway, MercadoPagoGateway $mpGateway): Entidade
    {
        $entidade = $gateway->encontrarPorIdentificadorUnico($this->uuid);

        if (!$entidade instanceof Entidade) {
            throw new DomainHttpException('Pagamento não encontrado', 404);
        }

        if (empty($entidade->mercadopagoId)) {
            throw new DomainHttpException('Pagamento não possui ID do Mercado Pago', 422);
        }

        // Chama o MP para estornar (lança exceção se falhar)
        $mpGateway->estornar($entidade->mercadopagoId);

        // Atualiza status localmente
        $entidade->estornar();

        $gateway->atualizar($entidade->uuid, $entidade->toUpdateDataArray());

        return $entidade;
    }
}
