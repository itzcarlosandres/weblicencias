<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Order;
use App\Services\WompiService;
use App\Services\CartService;
use App\Models\Setting;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;

class WompiController extends Controller
{
    protected CartService $cartService;
    protected WompiService $wompiService;

    public function __construct(CartService $cartService, WompiService $wompiService)
    {
        $this->cartService = $cartService;
        $this->wompiService = $wompiService;
    }

    public function pay(Order $order)
    {
        if ($order->user_id !== auth()->id()) {
            abort(403);
        }

        $publicKey = $this->wompiService->getPublicKey();
        if (! $publicKey || ! Setting::get('wompi_integrity_secret') || ! Setting::get('wompi_events_secret') || ! Setting::get('wompi_private_key')) {
            return redirect()->route('checkout.index')->with('error', 'La pasarela de Wompi no está configurada.');
        }
        if ($order->status !== 'pending' || $order->payment_method !== 'wompi') abort(404);
        if ($order->wompi_amount_in_cents === null) {
            $rate = \App\Services\CurrencyService::getExchangeRate();
            if (Setting::get('trm_valid_from', '') > now('America/Bogota')->toDateString() || Setting::get('trm_valid_until', '') < now('America/Bogota')->toDateString()) return redirect()->route('checkout.index')->with('error', 'La TRM oficial no está vigente; inténtalo más tarde.');
            $rate = (float) Setting::get('trm_official_rate', 0);
            if ($rate <= 0) return redirect()->route('checkout.index')->with('error', 'No hay una tasa de cambio disponible.');
            $amount = (int) round((float) $order->total * $rate) * 100;
            if ($amount <= 0) return redirect()->route('checkout.index')->with('error', 'El importe del pedido no es válido.');
            Order::whereKey($order->id)->whereNull('wompi_amount_in_cents')->update(['wompi_amount_in_cents' => $amount, 'wompi_exchange_rate' => $rate]);
            $order->refresh();
        }
        $amountInCop = $order->wompi_amount_in_cents / 100;

        $signature = $this->wompiService->generateSignature((string) $order->id, $amountInCop, 'COP');
        $amountInCents = (int) $order->wompi_amount_in_cents;

        return view('pages.wompi_checkout', compact('order', 'publicKey', 'amountInCents', 'signature'));
    }

    public function callback(Request $request)
    {
        // Redirección después de pagar en el widget
        $id = $request->query('id'); // Transaction ID en Wompi
        
        return redirect()->route('customer.orders')->with('success', 'Pago con Wompi procesado. Si fue aprobado, tus licencias llegarán pronto.');
    }

    public function webhook(Request $request)
    {
        // Webhook de Wompi
        $event = $request->input('event');
        $data = $request->input('data');
        $signature = $request->input('signature');
        $timestamp = $request->input('timestamp');
        $eventsSecret = Setting::get('wompi_events_secret', '');

        // Verify signature
        $requiredProperties = ['transaction.id', 'transaction.status', 'transaction.amount_in_cents'];
        if (is_array($signature) && isset($signature['properties'], $signature['checksum']) && is_array($signature['properties']) && $signature['properties'] === $requiredProperties && is_string($signature['checksum']) && is_array($data) && $timestamp && $eventsSecret) {
            $stringToHash = '';
            foreach ($signature['properties'] as $property) {
                $value = data_get($data, $property);
                if (! is_string($value) && ! is_numeric($value)) {
                    return response()->json(['error' => 'Invalid signed property'], 400);
                }
                $stringToHash .= $value;
            }
            $stringToHash .= $timestamp . $eventsSecret;
            
            $calculatedChecksum = hash('sha256', $stringToHash);
            
            if (! hash_equals($calculatedChecksum, strtolower($signature['checksum']))) {
                \Illuminate\Support\Facades\Log::warning('Wompi Webhook: Firma inválida.');
                return response()->json(['error' => 'Invalid signature'], 400);
            }
        } else {
            \Illuminate\Support\Facades\Log::warning('Wompi Webhook: Faltan parámetros de firma o el secreto no está configurado.');
            return response()->json(['error' => 'Missing signature properties'], 400);
        }
        
        if ($event === 'transaction.updated') {
            $transaction = $data['transaction'];
            $status = $transaction['status'];
            $orderId = $transaction['reference'];

            if ($status === 'APPROVED') {
                $privateKey = Setting::get('wompi_private_key');
                $transactionId = $transaction['id'] ?? null;
                if (! $privateKey || ! is_string($transactionId) || ! preg_match('/\A[A-Za-z0-9-]+\z/', $transactionId)) return response()->json(['error' => 'Unable to verify transaction'], 503);
                $expectedEnvironment = $this->wompiService->getEnvironment();
                if ($request->input('environment') !== $expectedEnvironment) return response()->json(['error' => 'Wrong environment'], 400);
                $base = $expectedEnvironment === 'test' ? 'https://sandbox.wompi.co' : 'https://production.wompi.co';
                try {
                    $response = Http::withToken($privateKey)->acceptJson()->timeout(8)->get($base.'/v1/transactions/'.$transactionId);
                } catch (\Throwable $e) {
                    Log::warning('Wompi: no se pudo verificar la transacción.');
                    return response()->json(['error' => 'Unable to verify transaction'], 503);
                }
                if (! $response->successful()) return response()->json(['error' => 'Unable to verify transaction'], 503);
                $verified = $response->json('data');
                if (! is_array($verified) || ($verified['id'] ?? null) !== $transactionId || ($verified['status'] ?? null) !== 'APPROVED' || ($verified['currency'] ?? null) !== 'COP') return response()->json(['error' => 'Transaction mismatch'], 400);
                $reference = (string) ($verified['reference'] ?? '');
                if ($reference === '' || ! ctype_digit($reference) || $reference !== (string) $orderId) return response()->json(['error' => 'Reference mismatch'], 400);
                $order = Order::find($reference);
                if (! $order || $order->payment_method !== 'wompi' || $order->wompi_amount_in_cents === null || ! isset($verified['amount_in_cents']) || (string) $verified['amount_in_cents'] !== (string) $order->wompi_amount_in_cents) return response()->json(['error' => 'Amount mismatch or missing snapshot'], 400);
                $updated = Order::whereKey($order->id)->where('status', 'pending')->update(['status' => 'paid', 'payment_status' => 'completed', 'payment_id' => $transactionId]);
                if ($updated || ($order->status === 'paid' && $order->payment_id === $transactionId)) app(\App\Services\DeliveryService::class)->processOrder($order->fresh());
            }
        }

        return response()->json(['status' => 'ok']);
    }
}
