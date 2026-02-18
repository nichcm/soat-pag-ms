<?php

namespace App\Infrastructure\Controller;

use App\Domain\UseCase\Pagamento\CreateUseCase;
use App\Domain\UseCase\Pagamento\ReadUseCase;
use App\Domain\UseCase\Pagamento\ReadOneUseCase;
use App\Domain\UseCase\Pagamento\ProcessarEstornoUseCase;
use App\Domain\UseCase\Pagamento\HandleWebhookUseCase;

use App\Infrastructure\Gateway\PagamentoGateway;
use App\Infrastructure\Gateway\MercadoPagoGateway;
use App\Infrastructure\Service\MercadoPagoService;

use App\Domain\Entity\Pagamento\RepositorioInterface as PagamentoRepositorio;
use App\Exception\DomainHttpException;

class Pagamento
{
    public readonly PagamentoRepositorio $repositorio;

    public function __construct() {}

    public function useRepositorio(PagamentoRepositorio $repo): self
    {
        $this->repositorio = $repo;
        return $this;
    }

    private function mpGateway(): MercadoPagoGateway
    {
        return new MercadoPagoGateway(new MercadoPagoService());
    }

    public function criar(
        string $ordemUuid,
        int    $valor,
        string $metodoPagamento,
        string $payerEmail,
        ?int   $parcelas = 1,
        ?string $token   = null,
        ?string $issuerId = null,
    ): array {
        if (!$this->repositorio instanceof PagamentoRepositorio) {
            throw new DomainHttpException('Repositório não definido', 500);
        }

        $gateway  = new PagamentoGateway($this->repositorio);
        $useCase  = new CreateUseCase($ordemUuid, $valor, $metodoPagamento, $payerEmail, $parcelas, $token, $issuerId);
        $res      = $useCase->exec($gateway, $this->mpGateway());

        return $res->toHttpResponse();
    }

    public function listar(?string $ordemUuid = null, ?string $status = null): array
    {
        if (!$this->repositorio instanceof PagamentoRepositorio) {
            throw new DomainHttpException('Repositório não definido', 500);
        }

        $gateway        = new PagamentoGateway($this->repositorio);
        $useCase        = new ReadUseCase();
        $useCase->ordemUuid = $ordemUuid;
        $useCase->status    = $status;

        return $useCase->exec($gateway);
    }

    public function obterUm(string $uuid): array
    {
        if (!$this->repositorio instanceof PagamentoRepositorio) {
            throw new DomainHttpException('Repositório não definido', 500);
        }

        $gateway = new PagamentoGateway($this->repositorio);
        $useCase = new ReadOneUseCase($uuid);

        return $useCase->exec($gateway)->toHttpResponse();
    }

    public function estornar(string $uuid): array
    {
        if (!$this->repositorio instanceof PagamentoRepositorio) {
            throw new DomainHttpException('Repositório não definido', 500);
        }

        $gateway = new PagamentoGateway($this->repositorio);
        $useCase = new ProcessarEstornoUseCase($uuid);

        return $useCase->exec($gateway, $this->mpGateway())->toHttpResponse();
    }

    public function processarWebhook(string $mercadopagoId, string $action): ?array
    {
        if (!$this->repositorio instanceof PagamentoRepositorio) {
            throw new DomainHttpException('Repositório não definido', 500);
        }

        $gateway = new PagamentoGateway($this->repositorio);
        $useCase = new HandleWebhookUseCase($mercadopagoId, $action);
        $res     = $useCase->exec($gateway, $this->mpGateway());

        return $res?->toHttpResponse();
    }
}
