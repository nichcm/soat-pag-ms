<?php

namespace App\Providers;

use App\Domain\Entity\Pagamento\RepositorioInterface as PagamentoRepository;
use App\Infrastructure\Repositories\PagamentoMongoRepository;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // "pagamento" repository binding
        $this->app->bind(
            PagamentoRepository::class,
            PagamentoMongoRepository::class
        );
    }

    public function boot(): void {}
}
