<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Setting;
use App\Models\User;
use App\Services\DeliveryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MercadoPagoSafetyTest extends TestCase
{
    use RefreshDatabase;

    private function order(): Order
    {
        Setting::set('mercadopago_access_token', 'test-token', 'payment');
        Setting::set('mercadopago_webhook_secret', 'test-secret', 'payment');
        $order = Order::create(['user_id' => User::factory()->create()->id, 'status' => 'pending', 'subtotal' => 10, 'total' => 10, 'payment_method' => 'mercadopago']);
        $order->forceFill(['mercadopago_currency' => 'COP', 'mercadopago_exchange_rate' => 4000, 'mercadopago_amount_cents' => 4000000])->save();
        return $order;
    }

    private function notifyPayment(string $id = '123')
    {
        $ts = '1700000000';
        $signature = hash_hmac('sha256', 'id:'.$id.';request-id:req-1;ts:'.$ts.';', 'test-secret');
        return $this->withHeaders(['x-request-id' => 'req-1', 'x-signature' => 'ts='.$ts.',v1='.$signature])
            ->postJson('/webhook/mercadopago?data.id='.$id, ['type' => 'payment', 'data' => ['id' => $id]]);
    }

    public function test_signed_payment_is_verified_and_processed_once(): void
    {
        $order = $this->order();
        Http::fake(['api.mercadopago.com/v1/payments/123' => Http::response(['id' => 123, 'status' => 'approved', 'external_reference' => (string) $order->id, 'currency_id' => 'COP', 'transaction_amount' => 40000])]);
        $this->mock(DeliveryService::class)->shouldReceive('processOrder')->once()->andReturn(true);
        $this->notifyPayment()->assertOk();
        $this->notifyPayment()->assertOk();
        $this->assertSame('123', $order->fresh()->payment_id);
        $this->assertSame('completed', $order->fresh()->payment_status);
    }

    public function test_invalid_signature_or_wrong_amount_cannot_complete_order(): void
    {
        $order = $this->order();
        $this->postJson('/webhook/mercadopago?data.id=123', ['type' => 'payment'])->assertUnauthorized();
        Http::fake(['api.mercadopago.com/*' => Http::response(['id' => 123, 'status' => 'approved', 'external_reference' => (string) $order->id, 'currency_id' => 'COP', 'transaction_amount' => 1])]);
        $this->notifyPayment()->assertOk();
        $this->assertSame('pending', $order->fresh()->status);
    }

    public function test_wrong_currency_is_not_accepted(): void
    {
        $order = $this->order();
        Http::fake(['api.mercadopago.com/*' => Http::response(['id' => 123, 'status' => 'approved', 'external_reference' => (string) $order->id, 'currency_id' => 'USD', 'transaction_amount' => 40000])]);
        $this->notifyPayment()->assertOk();
        $this->assertSame('pending', $order->fresh()->status);
    }

    public function test_payment_preference_uses_snapshot_instead_of_current_rate(): void
    {
        $order = $this->order();
        Http::fake(['api.mercadopago.com/checkout/preferences' => Http::response(['init_point' => 'https://www.mercadopago.com.co/checkout/test'])]);
        $this->actingAs($order->user)->withSession(['currency' => 'USD'])->get(route('checkout.mercadopago', $order))->assertRedirect('https://www.mercadopago.com.co/checkout/test');
        Http::assertSent(fn ($request) => $request['items'][0]['currency_id'] === 'COP' && $request['items'][0]['unit_price'] == 40000);
    }

    public function test_other_user_cannot_confirm_order(): void
    {
        $order = $this->order();
        $this->actingAs(User::factory()->create())->get(route('mercadopago.success', ['external_reference' => $order->id, 'payment_id' => 123]))->assertForbidden();
    }

    public function test_pending_payment_does_not_deliver(): void
    {
        $order = $this->order();
        Http::fake(['api.mercadopago.com/*' => Http::response(['id' => 123, 'status' => 'pending'])]);
        $this->mock(DeliveryService::class)->shouldNotReceive('processOrder');
        $this->notifyPayment()->assertOk();
        $this->assertSame('pending', $order->fresh()->status);
    }

    public function test_provider_failure_is_retryable(): void
    {
        $order = $this->order();
        Http::fake(['api.mercadopago.com/*' => Http::response([], 503)]);
        $this->notifyPayment()->assertStatus(503);
        $this->assertSame('pending', $order->fresh()->status);
    }

    public function test_missing_snapshot_cannot_be_paid(): void
    {
        $order = $this->order();
        $order->forceFill(['mercadopago_amount_cents' => null])->save();
        Http::fake(['api.mercadopago.com/*' => Http::response(['id' => 123, 'status' => 'approved', 'external_reference' => (string) $order->id, 'currency_id' => 'COP', 'transaction_amount' => 40000])]);
        $this->notifyPayment()->assertOk();
        $this->assertSame('pending', $order->fresh()->status);
    }
}
