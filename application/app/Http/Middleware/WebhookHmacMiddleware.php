<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class WebhookHmacMiddleware
{
    /**
     * Valida a assinatura HMAC-SHA256 do Mercado Pago.
     * Header x-signature: ts={timestamp},v1={hash}
     * Manifest: id:{payload.data.id};request-id:{x-request-id};ts:{ts};
     */
    public function handle(Request $request, Closure $next): Response
    {
        $secret    = config('mercadopago.webhook_secret');
        $xSig      = $request->header('x-signature', '');
        $requestId = $request->header('x-request-id', '');

        // Em ambiente de sandbox/desenvolvimento, pode pular a validação
        if (config('mercadopago.sandbox') && empty($secret)) {
            return $next($request);
        }

        if (empty($xSig)) {
            Log::warning('Webhook sem header x-signature');
            return response()->json(['err' => true, 'msg' => 'Assinatura ausente'], Response::HTTP_UNAUTHORIZED);
        }

        // Parsear "ts=...,v1=..."
        $parts = [];
        foreach (explode(',', $xSig) as $part) {
            [$key, $value] = explode('=', $part, 2);
            $parts[$key] = $value;
        }

        $ts = $parts['ts'] ?? '';
        $v1 = $parts['v1'] ?? '';

        if (empty($ts) || empty($v1)) {
            return response()->json(['err' => true, 'msg' => 'Assinatura malformada'], Response::HTTP_UNAUTHORIZED);
        }

        // Montar manifest
        $dataId   = $request->input('data.id', '');
        $manifest = "id:{$dataId};request-id:{$requestId};ts:{$ts};";

        // Calcular HMAC
        $computed = hash_hmac('sha256', $manifest, $secret);

        if (!hash_equals($computed, $v1)) {
            Log::warning('Assinatura HMAC inválida no webhook MP', compact('manifest', 'v1'));
            return response()->json(['err' => true, 'msg' => 'Assinatura inválida'], Response::HTTP_UNAUTHORIZED);
        }

        return $next($request);
    }
}
