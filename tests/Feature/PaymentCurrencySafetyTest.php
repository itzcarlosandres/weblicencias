<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PaymentCurrencySafetyTest extends TestCase
{
    use RefreshDatabase;

    public function test_wompi_rejects_unsigned_notifications(): void
    {
        $this->postJson(route('wompi.webhook'), [
            'event' => 'transaction.updated',
            'data' => ['transaction' => ['status' => 'APPROVED', 'reference' => '1']],
        ])->assertStatus(400);
    }

    public function test_wompi_checks_the_documented_fields_in_the_event_data(): void
    {
        Setting::set('wompi_events_secret', 'test-secret', 'payment');
        $properties = ['transaction.id', 'transaction.status', 'transaction.amount_in_cents'];
        $timestamp = 1530291411;
        $payload = [
            'event' => 'transaction.updated',
            'data' => ['transaction' => ['id' => 'test-123', 'status' => 'PENDING', 'amount_in_cents' => 50000, 'reference' => '1']],
            'signature' => ['properties' => $properties, 'checksum' => strtoupper(hash('sha256', 'test-123PENDING50000'.$timestamp.'test-secret'))],
            'timestamp' => $timestamp,
        ];
        $this->postJson(route('wompi.webhook'), $payload)->assertOk();
        $payload['data']['transaction']['status'] = 'APPROVED';
        $this->postJson(route('wompi.webhook'), $payload)->assertStatus(400);
    }

    public function test_paypal_rejects_a_return_for_another_users_order(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $order = Order::create(['user_id' => $owner->id, 'status' => 'pending', 'subtotal' => 10, 'total' => 10, 'payment_method' => 'paypal', 'payment_id' => 'TEST-ORDER']);

        $this->actingAs($other)->get(route('paypal.capture', ['order' => $order, 'token' => 'TEST-ORDER']))->assertForbidden();
        $this->assertSame('pending', $order->fresh()->status);
    }

    public function test_official_trm_is_validated_and_saved(): void
    {
        $this->travelTo(now()->setTimezone('America/Bogota')->startOfDay());
        $today = now('America/Bogota')->toDateString();
        Http::fake(['www.datos.gov.co/*' => Http::response([['valor' => '4000.25', 'unidad' => 'COP', 'vigenciadesde' => $today.'T00:00:00', 'vigenciahasta' => $today.'T00:00:00']])]);
        $this->assertSame(4000.25, \App\Services\CurrencyService::refreshRate());
        $this->assertSame($today, Setting::get('trm_valid_until'));
    }

    public function test_trm_failure_preserves_last_valid_rate(): void
    {
        Setting::set('trm_official_rate', '3950.5', 'general');
        Setting::set('trm_valid_until', '2020-01-01', 'general');
        Http::fake(['www.datos.gov.co/*' => Http::response([], 503)]);
        try {
            \App\Services\CurrencyService::refreshRate();
            $this->fail('La consulta fallida no debe indicar éxito.');
        } catch (\RuntimeException $e) {
            $this->assertSame('3950.5', Setting::get('trm_official_rate'));
            $this->assertNotEmpty(Setting::get('trm_last_error'));
        }
    }

    public function test_wompi_checks_authoritative_transaction_and_snapshot(): void
    {
        Mail::fake();
        Setting::set('wompi_events_secret', 'test-secret', 'payment');
        Setting::set('wompi_private_key', 'test-key', 'payment');
        Setting::set('wompi_sandbox_mode', '1', 'payment');
        $buyer = User::factory()->create();
        $order = Order::create(['user_id' => $buyer->id, 'status' => 'pending', 'subtotal' => 10, 'total' => 10, 'payment_method' => 'wompi']);
        $order->forceFill(['wompi_amount_in_cents' => 4000000, 'wompi_exchange_rate' => 4000])->save();
        $transaction = ['id' => 'tx-123', 'status' => 'APPROVED', 'amount_in_cents' => 4000000, 'reference' => (string) $order->id, 'currency' => 'COP'];
        Http::fake(['sandbox.wompi.co/*' => Http::response(['data' => $transaction])]);
        $timestamp = 1530291411;
        $payload = ['event' => 'transaction.updated', 'environment' => 'test', 'data' => ['transaction' => $transaction], 'timestamp' => $timestamp, 'signature' => ['properties' => ['transaction.id', 'transaction.status', 'transaction.amount_in_cents'], 'checksum' => hash('sha256', 'tx-123APPROVED4000000'.$timestamp.'test-secret')]];
        $this->postJson(route('wompi.webhook'), $payload)->assertOk();
        $this->assertSame('tx-123', $order->fresh()->payment_id);
        $this->postJson(route('wompi.webhook'), $payload)->assertOk();
    }
}
