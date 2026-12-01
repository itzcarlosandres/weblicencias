<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductDetailDemandTest extends TestCase
{
    use RefreshDatabase;

    public function test_demand_uses_only_recent_paid_units(): void
    {
        $category = Category::create(['name' => 'Software', 'is_active' => true, 'order' => 0]);
        $product = Product::create(['name' => 'Licencia', 'category_id' => $category->id, 'price' => 10, 'stock' => 10, 'is_active' => true, 'platform' => 'Windows']);
        $user = User::factory()->create();
        $order = Order::create(['user_id' => $user->id, 'status' => 'pending', 'subtotal' => 50, 'total' => 50]);
        OrderItem::create(['order_id' => $order->id, 'product_id' => $product->id, 'product_name' => $product->name, 'product_slug' => $product->slug, 'price' => 10, 'quantity' => 5]);
        $url = route('products.show', $product->slug);
        $this->get($url)->assertOk()->assertDontSee('En alta demanda esta semana')->assertSee('fa-brands fa-windows');
        $order->update(['status' => 'paid']);
        $this->get($url)->assertOk()->assertSee('En alta demanda esta semana');
        $order->forceFill(['created_at' => now()->subDays(8)])->save();
        $this->get($url)->assertOk()->assertDontSee('En alta demanda esta semana');
    }
}
