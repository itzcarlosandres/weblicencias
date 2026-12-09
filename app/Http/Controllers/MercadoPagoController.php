<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Setting;
use App\Services\CartService;
use App\Services\DeliveryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MercadoPagoController extends Controller
{
    public function pay(Order $order)
    {
        abort_unless($order->user_id === auth()->id(), 403);
        abort_unless($order->status === 'pending' && $order->payment_method === 'mercadopago', 404);
        $token = Setting::get('mercadopago_access_token', env('MERCADOPAGO_ACCESS_TOKEN'));
        if (! $token || ! Setting::get('mercadopago_webhook_secret') || $order->mercadopago_currency !== 'COP' || ! $order->mercadopago_amount_cents) {
            return redirect()->route('checkout.index')->with('error', 'Mercado Pago no está configurado o el pedido no tiene un importe confirmado.');
        }
        try {
            $response = Http::withToken($token)->acceptJson()->timeout(10)->post('https://api.mercadopago.com/checkout/preferences', [
                'items' => [[
                    'title' => 'Pedido '.$order->order_number.' en TodoKeys',
                    'quantity' => 1,
                    'unit_price' => $order->mercadopago_amount_cents / 100,
                    'currency_id' => 'COP',
                ]],
                'external_reference' => (string) $order->id,
                'notification_url' => route('mercadopago.webhook'),
                'back_urls' => [
                    'success' => route('mercadopago.success'),
                    'pending' => route('mercadopago.pending'),
                    'failure' => route('mercadopago.failure'),
                ],
                'auto_return' => 'approved',
            ]);
            $url = $response->json('init_point');
            if ($response->successful() && is_string($url) && parse_url($url, PHP_URL_SCHEME) === 'https' && preg_match('/(^|\.)mercadopago\.com(\.[a-z]{2})?$/i', (string) parse_url($url, PHP_URL_HOST))) {
                return redirect()->away($url);
            }
        } catch (\Throwable $e) {
            Log::warning('Mercado Pago: no se pudo crear la preferencia.');
        }
        return redirect()->route('checkout.index')->with('error', 'No se pudo iniciar el pago con Mercado Pago. Inténtalo más tarde.');
    }

    public function success(Request $request, CartService $cart)
    {
        $orderId = (string) $request->query('external_reference', '');
        $paymentId = (string) $request->query('payment_id', '');
        $order = ctype_digit($orderId) ? Order::find($orderId) : null;
        if (! $order || $order->user_id !== auth()->id()) abort(403);
        $result = $this->verifyPayment($paymentId, $orderId);
        if ($result === 'approved') {
            $cart->clear();
            return redirect()->route('customer.orders.show', $order)->with('success', 'Pago aprobado. Consulta el estado de tu entrega en el pedido.');
        }
        return redirect()->route('customer.orders.show', $order)->with('warning', 'El pago aún no pudo confirmarse. Consulta el estado del pedido más tarde.');
    }

    public function pending(Request $request)
    {
        $orderId = (string) $request->query('external_reference', '');
        $order = ctype_digit($orderId) ? Order::find($orderId) : null;
        if (! $order || $order->user_id !== auth()->id()) abort(403);
        return redirect()->route('customer.orders.show', $order)->with('warning', 'Tu pago está pendiente de aprobación por Mercado Pago.');
    }

    public function failure()
    {
        return redirect()->route('checkout.index')->with('error', 'El pago fue rechazado o cancelado. Intenta con otro método de pago.');
    }

    public function webhook(Request $request)
    {
        $secret = Setting::get('mercadopago_webhook_secret');
        $resourceId = (string) ($request->query('data_id') ?? $request->query('data.id') ?? '');
        $requestId = (string) $request->header('x-request-id');
        $parts = [];
        foreach (explode(',', (string) $request->header('x-signature')) as $part) {
            $pair = explode('=', trim($part), 2);
            if (count($pair) === 2) $parts[trim($pair[0])] = trim($pair[1]);
        }
        if (! $secret || ! ctype_digit($resourceId) || $requestId === '' || ! isset($parts['ts'], $parts['v1']) || ! ctype_digit($parts['ts'])) {
            return response()->json(['error' => 'Invalid signature'], 401);
        }
        $manifest = 'id:'.$resourceId.';request-id:'.$requestId.';ts:'.$parts['ts'].';';
        if (! hash_equals(hash_hmac('sha256', $manifest, $secret), strtolower($parts['v1']))) {
            return response()->json(['error' => 'Invalid signature'], 401);
        }
        if ($request->input('type') !== 'payment') return response()->json(['status' => 'ignored']);
        $result = $this->verifyPayment($resourceId);
        return $result === 'unavailable'
            ? response()->json(['error' => 'Unable to verify payment'], 503)
            : response()->json(['status' => 'ok']);
    }

    private function verifyPayment(string $paymentId, ?string $expectedOrderId = null): string
    {
        if (! ctype_digit($paymentId) || ! ($token = Setting::get('mercadopago_access_token', env('MERCADOPAGO_ACCESS_TOKEN')))) return 'invalid';
        try {
            $response = Http::withToken($token)->acceptJson()->timeout(10)->get('https://api.mercadopago.com/v1/payments/'.$paymentId);
        } catch (\Throwable $e) {
            return 'unavailable';
        }
        if (! $response->successful()) return 'unavailable';
        $payment = $response->json();
        if (! is_array($payment) || (string) ($payment['id'] ?? '') !== $paymentId) return 'invalid';
        if (($payment['status'] ?? '') !== 'approved') return 'pending';
        $reference = (string) ($payment['external_reference'] ?? '');
        if (! ctype_digit($reference) || ($expectedOrderId !== null && $reference !== $expectedOrderId)) return 'invalid';
        $order = Order::find($reference);
        $amount = $payment['transaction_amount'] ?? null;
        if (! $order || $order->payment_method !== 'mercadopago' || $order->mercadopago_currency !== 'COP' || $order->mercadopago_amount_cents === null || ($payment['currency_id'] ?? null) !== 'COP' || ! is_numeric($amount) || (int) round((float) $amount * 100) !== (int) $order->mercadopago_amount_cents) return 'invalid';
        $updated = Order::whereKey($order->id)->where('status', 'pending')->where('payment_method', 'mercadopago')->update([
            'status' => 'paid', 'payment_status' => 'completed', 'payment_id' => $paymentId,
        ]);
        if ($updated) app(DeliveryService::class)->processOrder($order->fresh());
        $order->refresh();
        return $order->payment_id === $paymentId && in_array($order->status, ['paid', 'processing', 'delivered'], true) ? 'approved' : 'invalid';
    }
}
