<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BundleOfferTest extends TestCase
{
    use RefreshDatabase;

    public function test_bundle_is_displayed_and_added_at_the_advertised_price(): void
    {
        $category = Category::create(['name' => 'Software', 'is_active' => true, 'order' => 0]);
        $first = Product::create(['name' => 'Primero', 'category_id' => $category->id, 'price' => 10, 'stock' => 5, 'is_active' => true]);
        $second = Product::create(['name' => 'Segundo', 'category_id' => $category->id, 'price' => 20, 'stock' => 5, 'is_active' => true]);

        $this->get(route('products.show', $first->slug))->assertOk()->assertSee('Añadir ambos al carrito')->assertSee('Segundo');
        $this->withHeader('X-Requested-With', 'XMLHttpRequest')->postJson(route('cart.addBundle'), ['product_id_1' => $first->id, 'product_id_2' => $second->id])->assertOk();
        $cart = session('cart');
        $this->assertEquals(8.5, $cart[$first->id]['price']);
        $this->assertEquals(17, $cart[$second->id]['price']);
        $this->withHeader('X-Requested-With', 'XMLHttpRequest')->postJson(route('cart.addBundle'), ['product_id_1' => $first->id, 'product_id_2' => $second->id])->assertUnprocessable();
        $this->assertEquals(1, session('cart')[$first->id]['quantity']);
    }
}
