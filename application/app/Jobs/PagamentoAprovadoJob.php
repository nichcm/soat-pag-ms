<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class PagamentoAprovadoJob implements ShouldQueue
{
    use Queueable;

    public function __construct(public array $payload = [])
    {
        $this->onConnection('rabbitmq');
        $this->onQueue('pagamento_aprovado_q');
    }

    public function handle(): void
    {
        // Processamento adicional se necessário
    }
}
