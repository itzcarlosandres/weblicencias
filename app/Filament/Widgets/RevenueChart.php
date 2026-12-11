<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use Filament\Widgets\ChartWidget;

class RevenueChart extends ChartWidget
{
    protected ?string $heading = 'Ingresos de los últimos 30 días';

    protected static ?bool $isLazyLoaded = false;

    protected function getData(): array
    {
        $labels = [];
        $values = [];
        $orders = Order::query()
            ->where(function ($query) {
                $query->whereIn('status', ['paid', 'delivered'])
                    ->orWhere(function ($q) {
                        $q->where('status', 'processing')
                            ->where('payment_status', 'completed');
                    });
            })
            ->whereDate('created_at', '>=', now()->subDays(29)->startOfDay())
            ->get(['created_at', 'total']);

        for ($days = 29; $days >= 0; $days--) {
            $day = now()->subDays($days);
            $labels[] = $day->format('d/m');
            $values[] = (float) $orders->filter(fn ($order) => $order->created_at->isSameDay($day))->sum('total');
        }

        return ['datasets' => [['label' => 'Ingresos', 'data' => $values, 'borderColor' => '#e8552e', 'backgroundColor' => 'rgba(232,85,46,.12)', 'fill' => true]], 'labels' => $labels];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
