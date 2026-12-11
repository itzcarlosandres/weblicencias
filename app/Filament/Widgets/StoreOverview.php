<?php

namespace App\Filament\Widgets;

use App\Models\License;
use App\Models\Order;
use App\Models\Product;
use App\Models\Ticket;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StoreOverview extends StatsOverviewWidget
{
    protected static ?bool $isLazyLoaded = false;

    protected function getStats(): array
    {
        $paidRevenue = Order::query()
            ->where(function ($query) {
                $query->whereIn('status', ['paid', 'delivered'])
                    ->orWhere(function ($q) {
                        $q->where('status', 'processing')
                            ->where('payment_status', 'completed');
                    });
            })
            ->sum('total');

        return [
            Stat::make('Ingresos de pedidos pagados', currency_format($paidRevenue)),
            Stat::make('Pedidos pendientes', Order::where('status', 'pending')->count()),
            Stat::make('Productos activos', Product::where('is_active', true)->count()),
            Stat::make('Licencias disponibles', License::where('status', 'available')->count()),
            Stat::make('Tickets abiertos', Ticket::where('status', 'open')->count()),
            Stat::make('Usuarios registrados', User::count()),
        ];
    }
}
