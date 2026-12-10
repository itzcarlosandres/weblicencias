<?php

namespace App\Livewire;

use App\Filament\Resources\OrderResource;
use App\Filament\Resources\TicketResource;
use App\Models\Order;
use App\Models\Ticket;
use Illuminate\Support\Facades\Cache;
use Livewire\Component;

class AdminNotificationsDropdown extends Component
{
    public function markAsRead(string $key): void
    {
        $readKeys = $this->getReadKeys();

        if (! in_array($key, $readKeys, true)) {
            $readKeys[] = $key;
            $readKeys = array_slice($readKeys, -200);
            Cache::forever($this->cacheKey(), $readKeys);
        }
    }

    public function markAllAsRead(): void
    {
        $readKeys = $this->getReadKeys();
        foreach ($this->buildItems() as $item) {
            if (! in_array($item['key'], $readKeys, true)) {
                $readKeys[] = $item['key'];
            }
        }

        Cache::forever($this->cacheKey(), array_slice($readKeys, -200));
    }

    public function render()
    {
        $readKeys = $this->getReadKeys();
        $items = collect($this->buildItems())->map(function (array $item) use ($readKeys) {
            $item['read'] = in_array($item['key'], $readKeys, true);

            return $item;
        });

        return view('livewire.admin-notifications-dropdown', [
            'items' => $items,
            'unreadCount' => $items->where('read', false)->count(),
            'pendingActivityUrl' => \App\Filament\Pages\PendingActivity::getUrl(panel: 'admin'),
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function buildItems(): array
    {
        try {
            $orders = Order::query()
                ->with('user')
                ->where('status', 'pending')
                ->latest()
                ->limit(8)
                ->get()
                ->map(fn (Order $order) => [
                    'key' => 'order:' . $order->id,
                    'type' => 'order',
                    'title' => 'Pedido #' . $order->order_number,
                    'subtitle' => ($order->user?->name ?? 'Cliente') . ' · ' . currency_format($order->total),
                    'time' => $order->created_at?->diffForHumans() ?? '',
                    'timestamp' => $order->created_at?->timestamp ?? 0,
                    'url' => OrderResource::getUrl('view', ['record' => $order], panel: 'admin'),
                ]);

            $tickets = Ticket::query()
                ->with('user')
                ->where('status', 'open')
                ->latest()
                ->limit(8)
                ->get()
                ->map(fn (Ticket $ticket) => [
                    'key' => 'ticket:' . $ticket->id,
                    'type' => 'ticket',
                    'title' => 'Ticket #' . $ticket->ticket_number,
                    'subtitle' => ($ticket->subject ?: 'Sin asunto') . ' · ' . ($ticket->user?->name ?? 'Cliente'),
                    'time' => $ticket->created_at?->diffForHumans() ?? '',
                    'timestamp' => $ticket->created_at?->timestamp ?? 0,
                    'url' => TicketResource::getUrl('view', ['record' => $ticket], panel: 'admin'),
                ]);

            return $orders
                ->concat($tickets)
                ->sortByDesc('timestamp')
                ->take(12)
                ->values()
                ->all();
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @return array<int, string>
     */
    private function getReadKeys(): array
    {
        return Cache::get($this->cacheKey(), []);
    }

    private function cacheKey(): string
    {
        return 'admin_read_notifications_' . (auth()->id() ?? 'guest');
    }
}
