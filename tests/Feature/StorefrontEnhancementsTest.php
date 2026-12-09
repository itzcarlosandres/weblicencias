<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorefrontEnhancementsTest extends TestCase
{
    use RefreshDatabase;

    public function test_auth_and_public_pages_render_successfully(): void
    {
        $this->get('/')->assertOk();
        $this->get('/register')->assertOk();
        $this->get('/forgot-password')->assertOk();
        $this->get('/reset-password/sample-token')->assertOk();
        $this->get('/estado-del-sistema')->assertOk()->assertSee('Estado del sistema');
        $this->get('/contacto')->assertOk();
        $this->get('/centro-de-ayuda')->assertOk();
        $this->get('/ofertas-flash')->assertOk();
    }

    public function test_order_receipt_requires_owner_and_renders_summary_without_keys(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $category = Category::create([
            'name' => 'Windows',
            'slug' => 'windows',
            'is_active' => true,
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Windows 11 Pro',
            'slug' => 'windows-11-pro',
            'price' => 19.99,
            'stock' => 5,
            'is_active' => true,
        ]);

        $order = Order::create([
            'user_id' => $owner->id,
            'order_number' => 'TK-RECEIPT-001',
            'subtotal' => 19.99,
            'tax' => 0,
            'discount' => 0,
            'total' => 19.99,
            'payment_method' => 'paypal',
            'payment_status' => 'completed',
            'status' => 'delivered',
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'product_slug' => $product->slug,
            'price' => 19.99,
            'quantity' => 1,
        ]);

        $this->get(route('customer.orders.receipt', $order))->assertRedirect(route('login'));

        $this->actingAs($otherUser)
            ->get(route('customer.orders.receipt', $order))
            ->assertForbidden();

        $this->actingAs($owner)
            ->get(route('customer.orders.receipt', $order))
            ->assertOk()
            ->assertSee('TK-RECEIPT-001')
            ->assertSee('Windows 11 Pro');
    }
}
