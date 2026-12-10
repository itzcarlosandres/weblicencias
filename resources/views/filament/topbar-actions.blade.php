@php
    $createProductUrl = \App\Filament\Resources\ProductResource::getUrl('create', panel: 'admin');
    $storeUrl = route('home');
@endphp

<div class="tk-topbar-actions">
    <a
        href="{{ $storeUrl }}"
        target="_blank"
        rel="noopener noreferrer"
        class="tk-topbar-btn tk-topbar-btn--ghost"
        title="Ver tienda"
    >
        <x-filament::icon icon="heroicon-o-arrow-top-right-on-square" class="tk-topbar-btn__icon" />
        <span class="tk-topbar-btn__label">Ver tienda</span>
    </a>

    <a href="{{ $createProductUrl }}" class="tk-topbar-btn tk-topbar-btn--primary" title="Crear producto">
        <x-filament::icon icon="heroicon-o-plus-circle" class="tk-topbar-btn__icon" />
        <span class="tk-topbar-btn__label">Crear producto</span>
    </a>

    @livewire('admin-notifications-dropdown')
</div>
