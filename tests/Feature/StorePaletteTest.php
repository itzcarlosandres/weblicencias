<?php

namespace Tests\Feature;

use App\Filament\Pages\StoreSettings;
use App\Models\Setting;
use App\Models\User;
use App\Support\StorePalette;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class StorePaletteTest extends TestCase
{
    use RefreshDatabase;

    public function test_palette_is_opt_in_and_sections_inherit_safely(): void
    {
        Setting::clearCache();
        $this->assertFalse(StorePalette::configured());
        Setting::set('store_palette_global_accent', '#123456', 'appearance');
        Setting::set('store_palette_header_accent', '#ABCDEF', 'appearance');
        $this->assertSame('#123456', StorePalette::values()['header']['accent']);
        Setting::set('store_palette_header_enabled', '1', 'appearance');
        $this->assertSame('#ABCDEF', StorePalette::values()['header']['accent']);
        Setting::set('store_palette_header_accent', 'red;}</style>', 'appearance');
        $this->assertSame('#123456', StorePalette::values()['header']['accent']);
        Setting::set('store_palette_configured', '1', 'appearance');
        $this->get('/')->assertOk()->assertSee('--store-global-accent: #123456', false)->assertDontSee('red;}</style>', false);
    }

    public function test_admin_can_save_and_restore_palette_without_touching_legacy_color(): void
    {
        Role::create(['name' => 'admin']);
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        Setting::set('primary_color', '#224466', 'appearance');
        $this->actingAs($admin);
        \Filament\Facades\Filament::setCurrentPanel(\Filament\Facades\Filament::getPanel('admin'));
        Livewire::test(StoreSettings::class)
            ->set('data.store_palette_global_accent', '#336699')
            ->call('save')->assertHasNoErrors();
        $this->assertSame('#336699', Setting::get('store_palette_global_accent'));
        $this->assertSame('#224466', Setting::get('primary_color'));
        $this->assertTrue(StorePalette::configured());
        Livewire::test(StoreSettings::class)->call('resetPalette', 'all')->call('save')->assertHasNoErrors();
        $this->assertFalse(StorePalette::configured());
        $this->assertSame('#224466', Setting::get('primary_color'));
    }

    public function test_invalid_color_is_rejected_without_publishing_palette(): void
    {
        Role::create(['name' => 'admin']);
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $this->actingAs($admin);
        \Filament\Facades\Filament::setCurrentPanel(\Filament\Facades\Filament::getPanel('admin'));
        Livewire::test(StoreSettings::class)
            ->set('data.store_palette_global_accent', 'red;}</style>')
            ->call('save')->assertHasErrors();
        $this->assertFalse(StorePalette::configured());
    }
}
