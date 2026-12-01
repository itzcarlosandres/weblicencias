<?php

namespace Tests\Feature;

use App\Filament\Resources\CategoryResource\Pages\EditCategory;
use App\Models\Category;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CategoryMenuIconTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_choose_an_icon_and_it_appears_in_the_store_menu(): void
    {
        Role::create(['name' => 'admin']);
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $category = Category::create(['name' => 'Windows', 'is_active' => true, 'order' => 0, 'icon' => 'legacy-icon']);

        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Livewire::test(EditCategory::class, ['record' => $category->getRouteKey()])
            ->fillForm(['icon' => 'fa-brands fa-windows'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('fa-brands fa-windows', $category->fresh()->icon);
        $this->get(route('products.index'))->assertOk()->assertSee('fa-brands fa-windows', false);
    }

    public function test_existing_unlisted_icon_is_preserved_when_editing(): void
    {
        Role::create(['name' => 'admin']);
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $category = Category::create(['name' => 'Software', 'is_active' => true, 'order' => 0, 'icon' => 'fa-solid fa-code']);

        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Livewire::test(EditCategory::class, ['record' => $category->getRouteKey()])
            ->fillForm(['name' => 'Software actualizado'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('fa-solid fa-code', $category->fresh()->icon);
    }
}
