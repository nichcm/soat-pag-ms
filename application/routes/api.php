<?php

use App\Http\Middleware\JsonWebTokenMiddleware;
use Illuminate\Support\Facades\Route;

require __DIR__ . "/pagamento.php";
require __DIR__ . "/webhook.php";

Route::get(
    "ping",
    fn() => response()->json([
        "err" => false,
        "msg" => "pong",
    ]),
)->withoutMiddleware(JsonWebTokenMiddleware::class);

Route::fallback(
    fn() => response()->json([
        "err" => true,
        "msg" => "Recurso não encontrado",
    ]),
);
