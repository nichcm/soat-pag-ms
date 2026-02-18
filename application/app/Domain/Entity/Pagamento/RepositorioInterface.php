<?php

declare(strict_types=1);

namespace App\Domain\Entity\Pagamento;

interface RepositorioInterface
{
    public function encontrarPorIdentificadorUnico(
        string $identificador,
        ?string $nomeIdentificador
    ): ?Entidade;

    public function criar(array $dados): array;
    public function listar(array $filtros = []): array;
    public function atualizar(string $uuid, array $novosDados): array;
    public function deletar(string $uuid): bool;
}
