<?php

declare(strict_types=1);

namespace App\Domain\UseCase\Pagamento;

use App\Domain\Entity\Pagamento\Entidade;
use App\Infrastructure\Gateway\PagamentoGateway;
use App\Exception\DomainHttpException;

class ReadOneUseCase
{
    public function __construct(public string $uuid) {}

    public function exec(PagamentoGateway $gateway): Entidade
    {
        $entidade = $gateway->encontrarPorIdentificadorUnico($this->uuid);

        if (!$entidade instanceof Entidade) {
            throw new DomainHttpException('Pagamento não encontrado', 404);
        }

        return $entidade;
    }
}
