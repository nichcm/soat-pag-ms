<?php

declare(strict_types=1);

namespace App\Domain\UseCase\Pagamento;

use App\Infrastructure\Gateway\PagamentoGateway;

class ReadUseCase
{
    public ?string $ordemUuid = null;
    public ?string $status    = null;

    public function exec(PagamentoGateway $gateway): array
    {
        $filtros = array_filter([
            'ordem_uuid' => $this->ordemUuid,
            'status'     => $this->status,
        ]);

        $pagamentos = $gateway->listar($filtros);

        return array_map(fn($p) => is_array($p) ? $p : $p->toArray(), $pagamentos);
    }
}
