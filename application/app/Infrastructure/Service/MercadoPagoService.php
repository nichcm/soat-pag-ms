<?php

declare(strict_types=1);

namespace App\Infrastructure\Service;

use MercadoPago\MercadoPagoConfig;
use MercadoPago\Client\Payment\PaymentClient;
use MercadoPago\Exceptions\MPApiException;
use App\Exception\DomainHttpException;

class MercadoPagoService
{
    private PaymentClient $client;

    public function __construct()
    {
        MercadoPagoConfig::setAccessToken(config('mercadopago.access_token'));

        $this->client = new PaymentClient();
    }

    /**
     * Cria um pagamento no Mercado Pago.
     * Para PIX, não é necessário token de cartão.
     */
    public function criarPagamento(array $dados): array
    {
        try {
            $request = [
                'transaction_amount' => $dados['transaction_amount'], // em reais (float)
                'description'        => $dados['description'],
                'payment_method_id'  => $dados['payment_method_id'],
                'external_reference' => $dados['external_reference'] ?? null,
                'notification_url'   => config('mercadopago.webhook_url'),
                'payer' => [
                    'email' => $dados['payer_email'],
                ],
            ];

            // Para cartão de crédito/débito
            if (!empty($dados['token'])) {
                $request['token']        = $dados['token'];
                $request['installments'] = $dados['installments'] ?? 1;
                $request['issuer_id']    = $dados['issuer_id'] ?? null;
            }

            $response = $this->client->create($request);

            return $this->formatarResposta($response);
        } catch (MPApiException $e) {
            throw new DomainHttpException(
                'Erro ao criar pagamento no Mercado Pago: ' . $e->getMessage(),
                $e->getApiResponse()->getStatusCode()
            );
        }
    }

    /**
     * Consulta o status de um pagamento pelo ID do Mercado Pago.
     */
    public function consultarPagamento(string|int $mercadopagoId): array
    {
        try {
            $response = $this->client->get((int) $mercadopagoId);

            return $this->formatarResposta($response);
        } catch (MPApiException $e) {
            throw new DomainHttpException(
                'Erro ao consultar pagamento no Mercado Pago: ' . $e->getMessage(),
                $e->getApiResponse()->getStatusCode()
            );
        }
    }

    /**
     * Processa estorno de um pagamento aprovado.
     */
    public function processarEstorno(string|int $mercadopagoId): array
    {
        try {
            $response = $this->client->refund((int) $mercadopagoId);

            return [
                'id'     => (string) $response->id,
                'status' => $response->status,
            ];
        } catch (MPApiException $e) {
            throw new DomainHttpException(
                'Erro ao processar estorno no Mercado Pago: ' . $e->getMessage(),
                $e->getApiResponse()->getStatusCode()
            );
        }
    }

    private function formatarResposta(object $response): array
    {
        $resultado = [
            'mercadopago_id' => (string) $response->id,
            'status'         => $response->status,
            'status_detalhe' => $response->status_detail ?? null,
        ];

        // Dados específicos de PIX
        if (!empty($response->point_of_interaction?->transaction_data)) {
            $txData = $response->point_of_interaction->transaction_data;
            $resultado['qr_code']        = $txData->qr_code ?? null;
            $resultado['qr_code_base64'] = $txData->qr_code_base64 ?? null;
            $resultado['ticket_url']     = $txData->ticket_url ?? null;
        }

        return $resultado;
    }
}
