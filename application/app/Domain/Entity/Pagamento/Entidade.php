<?php

declare(strict_types=1);

namespace App\Domain\Entity\Pagamento;

use DateTimeImmutable;
use InvalidArgumentException;

class Entidade
{
    public const STATUS_PENDENTE   = 'pendente';
    public const STATUS_APROVADO   = 'aprovado';
    public const STATUS_REJEITADO  = 'rejeitado';
    public const STATUS_CANCELADO  = 'cancelado';
    public const STATUS_ESTORNADO  = 'estornado';
    public const STATUS_EM_ANALISE = 'em_analise';

    public const METODO_PIX         = 'pix';
    public const METODO_CARTAO_CRED = 'cartao_credito';
    public const METODO_CARTAO_DEB  = 'cartao_debito';

    public function __construct(
        public string $uuid,
        public string $ordemUuid,
        public int $valor,                          // em centavos
        public string $status,
        public string $metodoPagamento,
        public string $payerEmail,
        public ?string $mercadopagoId    = null,
        public ?string $statusDetalhe    = null,
        public ?int    $parcelas         = 1,
        public ?string $qrCode           = null,
        public ?string $qrCodeBase64     = null,
        public ?string $ticketUrl        = null,
        public ?string $referenciaExterna = null,

        public DateTimeImmutable $criadoEm     = new DateTimeImmutable(),
        public DateTimeImmutable $atualizadoEm = new DateTimeImmutable(),
        public ?DateTimeImmutable $deletadoEm  = null,
    ) {
        $this->validacoes();
    }

    public function validacoes(): void
    {
        if ($this->valor <= 0) {
            throw new InvalidArgumentException('Valor do pagamento deve ser maior que zero');
        }

        if (empty($this->ordemUuid)) {
            throw new InvalidArgumentException('UUID da ordem é obrigatório');
        }

        if (empty($this->payerEmail) || !filter_var($this->payerEmail, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('E-mail do pagador inválido');
        }

        if (!in_array($this->status, [
            self::STATUS_PENDENTE,
            self::STATUS_APROVADO,
            self::STATUS_REJEITADO,
            self::STATUS_CANCELADO,
            self::STATUS_ESTORNADO,
            self::STATUS_EM_ANALISE,
        ])) {
            throw new InvalidArgumentException("Status de pagamento inválido: {$this->status}");
        }
    }

    public function aprovar(string $mercadopagoId, ?string $statusDetalhe = null): void
    {
        $this->status          = self::STATUS_APROVADO;
        $this->mercadopagoId   = $mercadopagoId;
        $this->statusDetalhe   = $statusDetalhe;
        $this->atualizadoEm    = new DateTimeImmutable();
    }

    public function rejeitar(string $mercadopagoId, ?string $statusDetalhe = null): void
    {
        $this->status          = self::STATUS_REJEITADO;
        $this->mercadopagoId   = $mercadopagoId;
        $this->statusDetalhe   = $statusDetalhe;
        $this->atualizadoEm    = new DateTimeImmutable();
    }

    public function estornar(): void
    {
        if ($this->status !== self::STATUS_APROVADO) {
            throw new InvalidArgumentException('Apenas pagamentos aprovados podem ser estornados');
        }
        $this->status        = self::STATUS_ESTORNADO;
        $this->atualizadoEm  = new DateTimeImmutable();
    }

    public function toHttpResponse(): array
    {
        return [
            'uuid'              => $this->uuid,
            'ordem_uuid'        => $this->ordemUuid,
            'valor'             => $this->valor,
            'status'            => $this->status,
            'status_detalhe'    => $this->statusDetalhe,
            'metodo_pagamento'  => $this->metodoPagamento,
            'payer_email'       => $this->payerEmail,
            'mercadopago_id'    => $this->mercadopagoId,
            'parcelas'          => $this->parcelas,
            'qr_code'           => $this->qrCode,
            'ticket_url'        => $this->ticketUrl,
            'referencia_externa' => $this->referenciaExterna,
            'criado_em'         => $this->criadoEm->format('d/m/Y H:i'),
            'atualizado_em'     => $this->atualizadoEm->format('d/m/Y H:i'),
        ];
    }

    public function toCreateDataArray(): array
    {
        return [
            'ordem_uuid'        => $this->ordemUuid,
            'valor'             => $this->valor,
            'status'            => $this->status,
            'status_detalhe'    => $this->statusDetalhe,
            'metodo_pagamento'  => $this->metodoPagamento,
            'payer_email'       => $this->payerEmail,
            'mercadopago_id'    => $this->mercadopagoId,
            'parcelas'          => $this->parcelas,
            'qr_code'           => $this->qrCode,
            'qr_code_base64'    => $this->qrCodeBase64,
            'ticket_url'        => $this->ticketUrl,
            'referencia_externa' => $this->referenciaExterna,
        ];
    }

    public function toUpdateDataArray(): array
    {
        return [
            'status'          => $this->status,
            'status_detalhe'  => $this->statusDetalhe,
            'mercadopago_id'  => $this->mercadopagoId,
            'atualizado_em'   => $this->atualizadoEm,
        ];
    }
}
