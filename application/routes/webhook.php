<?php

use App\Http\WebhookApi;
use App\Http\Middleware\WebhookHmacMiddleware;
use Illuminate\Support\Facades\Route;

// Rota pública — validação de assinatura feita pelo middleware WebhookHmacMiddleware
Route::post('/webhook/mercadopago', [WebhookApi::class, 'handle'])
    ->middleware(WebhookHmacMiddleware::class);
