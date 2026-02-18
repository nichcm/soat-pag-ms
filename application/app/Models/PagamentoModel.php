<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;
use MongoDB\Laravel\Eloquent\SoftDeletes;

class PagamentoModel extends Model
{
    use SoftDeletes;

    protected $connection = 'mongodb';
    protected $collection = 'pagamentos';

    public $timestamps = false;

    protected $fillable = [
        'uuid',
        'ordem_uuid',
        'valor',
        'status',
        'status_detalhe',
        'metodo_pagamento',
        'payer_email',
        'mercadopago_id',
        'parcelas',
        'qr_code',
        'qr_code_base64',
        'ticket_url',
        'referencia_externa',
        'criado_em',
        'atualizado_em',
        'deletado_em',
    ];

    protected $casts = [
        'valor'    => 'integer',
        'parcelas' => 'integer',
    ];

    const DELETED_AT = 'deletado_em';
}
