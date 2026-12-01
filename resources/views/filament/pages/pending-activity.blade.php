<x-filament-panels::page>
    <div class="space-y-5 max-w-4xl">
        <p class="text-sm text-gray-600 dark:text-gray-400">Resumen actual de asuntos que requieren atención. No es un historial de notificaciones.</p>
        <x-filament::section>
            <x-slot name="heading">Pedidos pendientes</x-slot>
            <p class="text-sm text-gray-600 dark:text-gray-400">{{ $pendingOrders }} {{ $pendingOrders === 1 ? 'pedido pendiente de pago' : 'pedidos pendientes de pago' }}.</p>
            <div class="mt-4"><x-filament::link :href="\App\Filament\Resources\OrderResource::getUrl('index')">Ver pedidos</x-filament::link></div>
        </x-filament::section>
        <x-filament::section>
            <x-slot name="heading">Tickets abiertos</x-slot>
            <p class="text-sm text-gray-600 dark:text-gray-400">{{ $openTickets }} {{ $openTickets === 1 ? 'ticket abierto' : 'tickets abiertos' }}.</p>
            <div class="mt-4"><x-filament::link :href="\App\Filament\Resources\TicketResource::getUrl('index')">Ver tickets</x-filament::link></div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
