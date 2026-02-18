<?php

declare(strict_types=1);

namespace App\Domain\UseCase\Pagamento;

use DateTimeImmutable;
use App\Domain\Entity\Pagamento\Entidade;
use App\Infrastructure\Gateway\PagamentoGateway;
use App\Infrastructure\Gateway\MercadoPagoGateway;
use App\Exception\DomainHttpException;

class CreateUseCase
{
    public function __construct(
        public string $ordemUuid,
        public int    $valor,           // em centavos
        public string $metodoPagamento,
        public string $payerEmail,
        public ?int   $parcelas = 1,
        public ?string $token   = null, // token do cartão (não necessário para PIX)
        public ?string $issuerId = null,
    ) {}

    public function exec(PagamentoGateway $gateway, MercadoPagoGateway $mpGateway): Entidade
    {
        // Verificar se já existe pagamento aprovado para esta ordem
        $pagamentoExistente = $gateway->encontrarPorIdentificadorUnico($this->ordemUuid, 'ordem_uuid');
        if ($pagamentoExistente instanceof Entidade && $pagamentoExistente->status === Entidade::STATUS_APROVADO) {
            throw new DomainHttpException('Já existe pagamento aprovado para esta ordem', 409);
        }

        // Montar entidade
        $entidade = new Entidade(
            uuid:            '',
            ordemUuid:       $this->ordemUuid,
            valor:           $this->valor,
            status:          Entidade::STATUS_PENDENTE,
            metodoPagamento: $this->metodoPagamento,
            payerEmail:      $this->payerEmail,
            parcelas:        $this->parcelas,
            referenciaExterna: $this->ordemUuid,
            criadoEm:        new DateTimeImmutable(),
            atualizadoEm:    new DateTimeImmutable(),
        );

        // Enviar para o Mercado Pago
        $respostaMp = $mpGateway->cobrar($entidade);

        // Mapear resposta do MP na entidade
        $entidade->mercadopagoId  = $respostaMp['mercadopago_id'];
        $entidade->statusDetalhe  = $respostaMp['status_detalhe'] ?? null;
        $entidade->qrCode         = $respostaMp['qr_code'] ?? null;
        $entidade->qrCodeBase64   = $respostaMp['qr_code_base64'] ?? null;
        $entidade->ticketUrl      = $respostaMp['ticket_url'] ?? null;

        // Ajustar status conforme resposta do MP
        $this->mapearStatus($entidade, $respostaMp['status']);

        // Persistir no banco
        $cadastro = $gateway->criar($entidade->toCreateDataArray());

        if (!is_array($cadastro)) {
            throw new DomainHttpException('Erro ao persistir pagamento', 500);
        }

        $entidade->uuid = $cadastro['uuid'];

        return $entidade;
    }

    private function mapearStatus(Entidade $entidade, string $statusMp): void
    {
        $entidade->status = match ($statusMp) {
            'approved'   => Entidade::STATUS_APROVADO,
            'rejected'   => Entidade::STATUS_REJEITADO,
            'cancelled'  => Entidade::STATUS_CANCELADO,
            'in_process' => Entidade::STATUS_EM_ANALISE,
            default      => Entidade::STATUS_PENDENTE,
        };
    }
}
