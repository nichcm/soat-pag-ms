<?php

declare(strict_types=1);

namespace App\Infrastructure\Repositories;

use Illuminate\Support\Str;
use App\Models\PagamentoModel;
use App\Domain\Entity\Pagamento\Entidade;
use App\Domain\Entity\Pagamento\RepositorioInterface;
use App\Domain\Entity\Pagamento\Mapper;

class PagamentoMongoRepository implements RepositorioInterface
{
    public function __construct(private readonly PagamentoModel $model) {}

    public function encontrarPorIdentificadorUnico(string $identificador, ?string $nomeIdentificador = 'uuid'): ?Entidade
    {
        $query = $this->model->query()->where($nomeIdentificador, $identificador);

        if ($query->exists()) {
            return (new Mapper())->fromModelToEntity($query->first());
        }

        return null;
    }

    public function criar(array $dados): array
    {
        $model = $this->model->query()->create([
            ...$dados,
            'uuid'       => Str::uuid()->toString(),
            'criado_em'  => now()->format('Y-m-d H:i:s'),
            'atualizado_em' => now()->format('Y-m-d H:i:s'),
        ]);

        return $model->refresh()->toArray();
    }

    public function listar(array $filtros = []): array
    {
        $query = $this->model->query()->whereNull('deletado_em');

        if (!empty($filtros['ordem_uuid'])) {
            $query->where('ordem_uuid', $filtros['ordem_uuid']);
        }

        if (!empty($filtros['status'])) {
            $query->where('status', $filtros['status']);
        }

        return $query->get()->toArray();
    }

    public function atualizar(string $uuid, array $novosDados): array
    {
        $model = $this->model->query()->where('uuid', $uuid)->firstOrFail();
        $model->update(array_merge($novosDados, ['atualizado_em' => now()->format('Y-m-d H:i:s')]));

        return $model->refresh()->toArray();
    }

    public function deletar(string $uuid): bool
    {
        return (bool) $this->model->query()->where('uuid', $uuid)->delete();
    }
}
