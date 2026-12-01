@php
    $product = $getRecord();
    $flags = [
        ['label' => 'Destacado', 'key' => 'is_featured', 'active' => $product->is_featured, 'icon' => 'star'],
        ['label' => 'Paquete', 'key' => 'is_bundle', 'active' => $product->is_bundle, 'icon' => 'cube'],
        ['label' => 'Más vendido', 'key' => 'is_bestseller', 'active' => $product->is_bestseller, 'icon' => 'arrow-trending-up'],
        ['label' => 'Oferta destacada', 'key' => 'is_top_deal', 'active' => $product->is_top_deal, 'icon' => 'gift'],
    ];
@endphp
<div style="display:flex;align-items:center;gap:12px;white-space:nowrap" role="group" aria-label="Promociones de {{ $product->name }}">
    @foreach($flags as $flag)
        <button type="button" class="product-promotion-toggle {{ $flag['active'] ? 'is-active' : '' }}" title="{{ $flag['active'] ? 'Desactivar' : 'Activar' }} {{ $flag['label'] }}" aria-label="{{ $flag['active'] ? 'Desactivar' : 'Activar' }} {{ $flag['label'] }} para {{ $product->name }}" aria-pressed="{{ $flag['active'] ? 'true' : 'false' }}" wire:click.stop="setPromotionFlag({{ $product->getKey() }}, '{{ $flag['key'] }}', {{ $flag['active'] ? 'false' : 'true' }})" wire:loading.attr="disabled" wire:target="setPromotionFlag">
            <x-filament::icon :icon="'heroicon-'.($flag['active'] ? 's-' : 'o-').$flag['icon']" style="width:18px;height:18px" />
        </button>
    @endforeach
</div>
