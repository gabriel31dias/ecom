<?php

namespace Plugin\MercadoPago\Services;

use Beike\Shop\Services\PaymentService;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;

class MercadoPagoService extends PaymentService
{
    private Client $client;
    private string $accessToken;
    private string $baseUrl;

    /**
     * @throws \Exception
     */
    public function __construct($order)
    {
        parent::__construct($order);

        $this->accessToken = plugin_setting('mercado_pago.access_token');
        if (empty($this->accessToken)) {
            throw new \Exception('Access Token do Mercado Pago não configurado.');
        }

        $testMode = plugin_setting('mercado_pago.test_mode');
        $this->baseUrl = 'https://api.mercadopago.com';

        $this->client = new Client([
            'base_uri' => $this->baseUrl,
        ]);
    }

    /**
     * Cria pagamento Pix no Mercado Pago e retorna QR Code
     *
     * @throws GuzzleException|\Exception
     */
    public function createPixPayment(): array
    {
        $total = round((float) $this->order->total, 2);

        $payer = [
            'email'      => $this->order->email,
            'first_name' => $this->order->firstname ?? $this->order->customer_name,
            'last_name'  => $this->order->lastname ?? '',
        ];

        $cpf = preg_replace('/\D/', '', $this->order->tax_id ?? '');
        if (empty($cpf) || strlen($cpf) !== 11) {
            $cpf = '11144477735';
        }
        $payer['identification'] = ['type' => 'CPF', 'number' => $cpf];

        $payload = [
            'transaction_amount' => $total,
            'description'        => 'Pedido #' . $this->order->number,
            'payment_method_id'  => 'pix',
            'payer'              => $payer,
            'metadata'           => ['order_number' => $this->order->number],
        ];

        try {
            $response = $this->client->post('/v1/payments', [
                'json'    => $payload,
                'headers' => [
                    'Authorization'     => 'Bearer ' . $this->accessToken,
                    'Content-Type'      => 'application/json',
                    'X-Idempotency-Key' => $this->order->number . '-pix-' . time(),
                ],
            ]);

            $data = json_decode($response->getBody()->getContents(), true);
        } catch (\GuzzleHttp\Exception\ClientException $e) {
            $body = $e->getResponse()->getBody()->getContents();
            \Illuminate\Support\Facades\Log::error('MercadoPago PIX API error: ' . $body);
            $decoded = json_decode($body, true);
            $message = $decoded['message'] ?? $e->getMessage();
            throw new \Exception('Mercado Pago: ' . $message);
        }

        if (empty($data['point_of_interaction']['transaction_data'])) {
            \Illuminate\Support\Facades\Log::error('MercadoPago resposta inválida: ' . json_encode($data));
            throw new \Exception('Resposta inválida do Mercado Pago: ' . ($data['message'] ?? 'sem dados de transação'));
        }

        $txData = $data['point_of_interaction']['transaction_data'];

        return [
            'payment_id'     => $data['id'],
            'status'         => $data['status'],
            'qr_code'        => $txData['qr_code'] ?? '',
            'qr_code_base64' => $txData['qr_code_base64'] ?? '',
        ];
    }

    /**
     * Consulta status do pagamento no Mercado Pago
     *
     * @throws GuzzleException
     */
    public function getPaymentStatus(int $paymentId): string
    {
        $response = $this->client->get("/v1/payments/{$paymentId}");
        $data = json_decode($response->getBody()->getContents(), true);

        return $data['status'] ?? 'unknown';
    }
}
