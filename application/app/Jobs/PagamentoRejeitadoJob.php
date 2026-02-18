<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class PagamentoRejeitadoJob implements ShouldQueue
{
    use Queueable;

    public function __construct(public array $payload = [])
    {
        $this->onConnection('rabbitmq');
        $this->onQueue('pagamento_rejeitado_q');
    }

    public function handle(): void
    {
        // Processamento adicional se necessário
    }
}
