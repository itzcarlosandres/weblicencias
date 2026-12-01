<?php

namespace Tests\Feature;

use App\Filament\Resources\RegionResource\Pages\ManageRegions;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RegionManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_admin_can_manage_regions_and_country_selection_is_saved(): void
    {
        $this->get('/admin/regions')->assertRedirect('/admin/login');
        $this->actingAs(User::factory()->create())->get('/admin/regions')->assertForbidden();
        Role::create(['name' => 'admin']);
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $this->actingAs($admin)->get('/admin/regions')->assertOk();

        Livewire::test(ManageRegions::class)
            ->callAction('create', ['type' => 'region', 'value' => 'Latinoamérica', 'countries' => ['CO', 'MX']])
            ->assertHasNoActionErrors();
        $region = ProductAttribute::where('value', 'Latinoamérica')->firstOrFail();
        $this->assertEqualsCanonicalizing(['CO', 'MX'], $region->countries);
        Livewire::test(ManageRegions::class)
            ->callAction(TestAction::make('edit')->table($region), ['countries' => ['CO']])
            ->assertHasNoActionErrors();
        $this->assertSame(['CO'], $region->fresh()->countries);
    }

    public function test_product_page_uses_only_configured_countries(): void
    {
        $category = Category::create(['name' => 'Software', 'is_active' => true, 'order' => 0]);
        $product = Product::create(['name' => 'Licencia de prueba', 'category_id' => $category->id, 'price' => 10, 'region' => 'Global', 'is_active' => true]);
        $this->get(route('products.show', $product->slug))->assertOk()->assertSee('Por confirmar')->assertDontSee('195 países');
        ProductAttribute::create(['type' => 'region', 'value' => 'Global', 'countries' => ['CO', 'MX']]);
        $this->get(route('products.show', $product->slug))->assertOk()->assertSee('2 países')->assertSee('data-configured="true"', false)->assertSee('CO', false);
    }
}
