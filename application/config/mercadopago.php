<?php

return [
    'access_token'   => env('MERCADOPAGO_ACCESS_TOKEN', ''),
    'public_key'     => env('MERCADOPAGO_PUBLIC_KEY', ''),
    'webhook_secret' => env('MERCADOPAGO_WEBHOOK_SECRET', ''),
    'webhook_url'    => env('WEBHOOK_URL', ''),
    'sandbox'        => env('MERCADOPAGO_SANDBOX', true),
];
