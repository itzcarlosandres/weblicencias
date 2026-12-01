<?php

namespace Tests\Feature;

use App\Filament\Resources\ProductResource\Pages\ListProducts;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ProductPromotionFlagsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_see_active_and_inactive_promotions_in_product_list(): void
    {
        Role::create(['name' => 'admin']);
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $category = Category::create(['name' => 'Software', 'is_active' => true, 'order' => 0]);
        Product::create(['name' => 'Producto de prueba', 'category_id' => $category->id, 'price' => 10, 'is_featured' => true, 'is_bundle' => false, 'is_bestseller' => true, 'is_top_deal' => false, 'is_active' => true]);

        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $page = Livewire::test(ListProducts::class)
            ->assertSee('Desactivar Destacado')
            ->assertSee('Activar Paquete')
            ->assertSee('Desactivar Más vendido')
            ->assertSee('Activar Oferta destacada');
        $document = new \DOMDocument();
        @$document->loadHTML($page->html());
        $xpath = new \DOMXPath($document);
        $this->assertSame(4, $xpath->query('//button[contains(@class, "product-promotion-toggle")]')->length);
        $this->assertSame(0, $xpath->query('//a//button[contains(@class, "product-promotion-toggle")]')->length);
    }

    public function test_admin_can_activate_and_deactivate_each_flag_without_changing_other_fields(): void
    {
        Role::create(['name' => 'admin']);
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $category = Category::create(['name' => 'Software', 'is_active' => true, 'order' => 0]);
        $product = Product::create(['name' => 'Producto de prueba', 'category_id' => $category->id, 'price' => 10, 'is_active' => true]);
        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $page = Livewire::test(ListProducts::class);
        foreach (['is_featured', 'is_bundle', 'is_bestseller', 'is_top_deal'] as $flag) {
            $page->call('setPromotionFlag', $product->id, $flag, true)->assertSuccessful();
            $this->assertTrue($product->fresh()->{$flag});
            $page->call('setPromotionFlag', $product->id, $flag, false)->assertSuccessful();
            $this->assertFalse($product->fresh()->{$flag});
        }
        $page->call('setPromotionFlag', $product->id, 'is_active', false)->assertStatus(422);
        $this->assertTrue($product->fresh()->is_active);
    }

    public function test_non_admin_cannot_change_promotion_flags(): void
    {
        Role::create(['name' => 'admin']);
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $category = Category::create(['name' => 'Software', 'is_active' => true, 'order' => 0]);
        $product = Product::create(['name' => 'Producto de prueba', 'category_id' => $category->id, 'price' => 10, 'is_active' => true]);
        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $page = Livewire::test(ListProducts::class);
        $this->actingAs(User::factory()->create());
        $page->call('setPromotionFlag', $product->id, 'is_featured', true)->assertForbidden();
        $this->assertFalse($product->fresh()->is_featured);
    }
}
