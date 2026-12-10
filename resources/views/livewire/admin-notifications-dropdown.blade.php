<div
    class="tk-notif-dropdown"
    x-data="{ open: false }"
    @click.outside="open = false"
    @keydown.escape.window="open = false"
>
    <button
        type="button"
        class="tk-topbar-btn tk-topbar-btn--icon"
        :class="{ 'is-active': open }"
        @click="open = !open"
        title="Notificaciones y pendientes"
        aria-label="Notificaciones y pendientes"
        :aria-expanded="open"
    >
        <x-filament::icon icon="heroicon-o-bell" class="tk-topbar-btn__icon" />
        @if ($unreadCount > 0)
            <span class="tk-topbar-badge">{{ $unreadCount > 99 ? '99+' : $unreadCount }}</span>
        @endif
    </button>

    <div
        x-show="open"
        x-transition.opacity.duration.150ms
        x-cloak
        class="tk-notif-panel"
    >
        <div class="tk-notif-panel__head">
            <div class="tk-notif-panel__title-wrap">
                <span class="tk-notif-panel__title">Notificaciones</span>
                @if ($unreadCount > 0)
                    <span class="tk-notif-panel__count">{{ $unreadCount }}</span>
                @endif
            </div>

            @if ($unreadCount > 0)
                <button
                    type="button"
                    wire:click="markAllAsRead"
                    class="tk-notif-panel__mark-all"
                >
                    Marcar todo como leído
                </button>
            @endif
        </div>

        <div class="tk-notif-panel__list">
            @forelse ($items as $item)
                <div class="tk-notif-item {{ $item['read'] ? 'is-read' : '' }}" wire:key="notif-{{ $item['key'] }}">
                    <a
                        href="{{ $item['url'] }}"
                        wire:click="markAsRead('{{ $item['key'] }}')"
                        class="tk-notif-item__link"
                    >
                        <span class="tk-notif-item__icon tk-notif-item__icon--{{ $item['type'] }}">
                            @if ($item['type'] === 'order')
                                <x-filament::icon icon="heroicon-o-shopping-bag" class="w-4 h-4" />
                            @else
                                <x-filament::icon icon="heroicon-o-ticket" class="w-4 h-4" />
                            @endif
                        </span>

                        <span class="tk-notif-item__body">
                            <span class="tk-notif-item__title">
                                @if (! $item['read'])
                                    <span class="tk-notif-item__dot" aria-hidden="true"></span>
                                @endif
                                {{ $item['title'] }}
                            </span>
                            <span class="tk-notif-item__subtitle">{{ $item['subtitle'] }}</span>
                            @if ($item['time'])
                                <span class="tk-notif-item__time">{{ $item['time'] }}</span>
                            @endif
                        </span>
                    </a>

                    @if (! $item['read'])
                        <button
                            type="button"
                            wire:click.stop="markAsRead('{{ $item['key'] }}')"
                            class="tk-notif-item__check"
                            title="Marcar como leída"
                            aria-label="Marcar como leída"
                        >
                            <x-filament::icon icon="heroicon-o-check" class="w-3.5 h-3.5" />
                        </button>
                    @else
                        <span class="tk-notif-item__read-tag" title="Leída">
                            <x-filament::icon icon="heroicon-o-check-circle" class="w-4 h-4" />
                        </span>
                    @endif
                </div>
            @empty
                <div class="tk-notif-empty">
                    <x-filament::icon icon="heroicon-o-bell-slash" class="tk-notif-empty__icon" />
                    <p class="tk-notif-empty__title">Todo al día</p>
                    <p class="tk-notif-empty__desc">No tienes pedidos pendientes ni tickets abiertos.</p>
                </div>
            @endforelse
        </div>

        <div class="tk-notif-panel__foot">
            <a href="{{ $pendingActivityUrl }}" class="tk-notif-panel__all">
                Ver resumen completo
            </a>
        </div>
    </div>
</div>
