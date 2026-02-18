<?php

declare(strict_types=1);

namespace App\Domain\Entity\Pagamento;

use App\Models\PagamentoModel;
use DateTimeImmutable;

class Mapper
{
    public function fromModelToEntity(PagamentoModel $m): Entidade
    {
        return new Entidade(
            uuid:             $m->uuid,
            ordemUuid:        $m->ordem_uuid,
            valor:            (int) $m->valor,
            status:           $m->status,
            metodoPagamento:  $m->metodo_pagamento,
            payerEmail:       $m->payer_email,
            mercadopagoId:    $m->mercadopago_id,
            statusDetalhe:    $m->status_detalhe,
            parcelas:         $m->parcelas,
            qrCode:           $m->qr_code,
            qrCodeBase64:     $m->qr_code_base64,
            ticketUrl:        $m->ticket_url,
            referenciaExterna: $m->referencia_externa,
            criadoEm:         new DateTimeImmutable($m->criado_em),
            atualizadoEm:     new DateTimeImmutable($m->atualizado_em),
            deletadoEm:       $m->deletado_em ? new DateTimeImmutable($m->deletado_em) : null,
        );
    }
}
