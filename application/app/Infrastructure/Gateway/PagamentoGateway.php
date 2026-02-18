<?php

namespace App\Infrastructure\Gateway;

use App\Domain\Entity\Pagamento\Entidade;
use App\Domain\Entity\Pagamento\RepositorioInterface;

class PagamentoGateway
{
    public function __construct(public readonly RepositorioInterface $repositorio) {}

    public function encontrarPorIdentificadorUnico(string $identificador, string $nomeIdentificador = 'uuid'): ?Entidade
    {
        return $this->repositorio->encontrarPorIdentificadorUnico($identificador, $nomeIdentificador);
    }

    public function criar(array $dados): array
    {
        return $this->repositorio->criar($dados);
    }

    public function listar(array $filtros = []): array
    {
        return $this->repositorio->listar($filtros);
    }

    public function atualizar(string $uuid, array $novosDados): array
    {
        return $this->repositorio->atualizar($uuid, $novosDados);
    }

    public function deletar(string $uuid): bool
    {
        return $this->repositorio->deletar($uuid);
    }
}
