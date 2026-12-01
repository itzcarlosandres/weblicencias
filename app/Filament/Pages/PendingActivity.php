<?php

namespace App\Filament\Pages;

use App\Models\Order;
use App\Models\Ticket;
use Filament\Pages\Page;

class PendingActivity extends Page
{
    protected static ?string $title = 'Notificaciones y pendientes';
    protected static bool $shouldRegisterNavigation = false;
    protected string $view = 'filament.pages.pending-activity';

    public function getViewData(): array
    {
        return [
            'pendingOrders' => Order::where('status', 'pending')->count(),
            'openTickets' => Ticket::where('status', 'open')->count(),
        ];
    }
}
