<?php

namespace App\Providers\Filament;

use App\Filament\Widgets\StoreOverview;
use App\Filament\Widgets\RevenueChart;
use App\Filament\Widgets\RecentOrders;
use App\Filament\Widgets\TopProducts;
use App\Filament\Pages\PendingActivity;
use App\Filament\Pages\StoreSettings;
use App\Filament\Resources\ProductResource;
use Filament\Actions\Action;
use App\Http\Middleware\SetAdminLocale;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\View\PanelsRenderHook;
use Filament\Support\Colors\Color;
use Filament\Enums\ThemeMode;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminNuevoPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('admin')
            ->path('admin')
            ->login()
            ->brandName('TodoKeys')
            ->favicon(function (): string {
                try {
                    $favicon = \Illuminate\Support\Facades\Schema::hasTable('settings')
                        ? \App\Models\Setting::get('favicon')
                        : null;
                    return $favicon ? asset('storage/settings/' . $favicon) : asset('favicon.ico');
                } catch (\Throwable $e) {
                    return asset('favicon.ico');
                }
            })
            ->font('Manrope')
            ->navigationGroups(['Catálogo', 'Ventas', 'Clientes', 'Contenido', 'Sistema'])
            ->userMenuItems([
                Action::make('viewStore')->label('Ver tienda')->icon('heroicon-o-arrow-top-right-on-square')->url(fn () => route('home'))->openUrlInNewTab(),
                Action::make('createProduct')->label('Crear producto')->icon('heroicon-o-plus-circle')->url(fn () => ProductResource::getUrl('create')),
                Action::make('pendingActivity')->label('Notificaciones y pendientes')->icon('heroicon-o-bell')->url(fn () => PendingActivity::getUrl()),
                Action::make('storeSettings')->label('Configuración')->icon('heroicon-o-cog-6-tooth')->url(fn () => StoreSettings::getUrl()),
            ])
            ->renderHook(PanelsRenderHook::HEAD_END, fn () => view('filament.admin-theme'))
            ->colors(['primary' => Color::hex('#e8552e')])
            ->darkMode(isForced: true)
            ->defaultThemeMode(ThemeMode::Dark)
            ->pages([Dashboard::class])
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->widgets([StoreOverview::class, RevenueChart::class, RecentOrders::class, TopProducts::class])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                ValidateCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->middleware([SetAdminLocale::class], isPersistent: true)
            ->authMiddleware([Authenticate::class], isPersistent: true);
    }
}
