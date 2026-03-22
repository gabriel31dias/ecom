<?php

namespace Plugin\MercadoPago\Controllers;

use Beike\Repositories\OrderPaymentRepo;
use Beike\Repositories\OrderRepo;
use Beike\Services\StateMachineService;
use Beike\Shop\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Plugin\MercadoPago\Services\MercadoPagoService;

class MercadoPagoController extends Controller
{
    /**
     * Cria o pagamento Pix e retorna QR Code para o frontend
     */
    public function createPix(Request $request): JsonResponse
    {
        try {
            $number   = $request->input('order_number');
            $customer = current_customer();
            $order    = OrderRepo::getOrderByNumber($number, $customer);

            $service = new MercadoPagoService($order);
            $pixData  = $service->createPixPayment();

            OrderPaymentRepo::createOrUpdatePayment($order->id, [
                'request'  => ['order_number' => $number],
                'response' => $pixData,
            ]);

            return json_success('Pix gerado com sucesso', $pixData);

        } catch (\Exception $e) {
            Log::error('MercadoPago PIX error: ' . $e->getMessage());
            return json_fail($e->getMessage());
        }
    }

    /**
     * Retorna o status atual do pedido para o polling do frontend
     */
    public function orderStatus(Request $request): JsonResponse
    {
        try {
            $number   = $request->input('order_number');
            $customer = current_customer();
            $order    = OrderRepo::getOrderByNumber($number, $customer);

            return json_success('ok', ['status' => $order->status]);
        } catch (\Exception $e) {
            return json_fail($e->getMessage());
        }
    }

    /**
     * Webhook do Mercado Pago — chamado quando o pagamento é confirmado
     */
    public function callback(Request $request): JsonResponse
    {
        Log::info('====== MercadoPago Callback ======');

        try {
            $data   = $request->all();
            $action = $data['action'] ?? $data['type'] ?? '';
            Log::info('MercadoPago action: ' . $action);

            if (!in_array($action, ['payment.updated', 'payment.created'])) {
                return response()->json(['status' => 'ignored']);
            }

            $paymentId = $data['data']['id'] ?? null;
            if (!$paymentId) {
                return response()->json(['status' => 'no_payment_id']);
            }

            // Busca o pagamento no MP para pegar o order_number
            $accessToken = plugin_setting('mercado_pago.access_token');
            $mpResponse  = \Http::withToken($accessToken)
                ->get("https://api.mercadopago.com/v1/payments/{$paymentId}");

            $payment     = $mpResponse->json();
            $status      = $payment['status'] ?? '';
            $orderNumber = $payment['metadata']['order_number'] ?? '';

            Log::info("MercadoPago payment {$paymentId} status: {$status} order: {$orderNumber}");

            if ($status === 'approved' && $orderNumber) {
                $order = OrderRepo::getOrderByNumber($orderNumber);
                if ($order && $order->status === 'unpaid') {
                    StateMachineService::getInstance($order)->setShipment()->changeStatus(StateMachineService::PAID);
                    Log::info("Pedido {$orderNumber} marcado como pago.");
                }
            }

            return response()->json(['status' => 'ok']);

        } catch (\Exception $e) {
            Log::error('MercadoPago callback error: ' . $e->getMessage());
            return response()->json(['status' => 'error', 'message' => $e->getMessage()]);
        }
    }
}
