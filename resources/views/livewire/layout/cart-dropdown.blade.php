<div x-data="{ open: false, previousOverflow: '', show() { this.previousOverflow = document.body.style.overflow; document.body.style.overflow = 'hidden'; this.open = true; this.$nextTick(() => this.$refs.closeButton.focus()); }, close() { if (!this.open) return; this.open = false; document.body.style.overflow = this.previousOverflow; this.$nextTick(() => this.$refs.trigger.focus()); }, trap(event) { const items = [...this.$refs.panel.querySelectorAll('a[href], button:not([disabled])')].filter(el => el.offsetParent !== null); if (!items.length) return; if (event.shiftKey && document.activeElement === items[0]) { event.preventDefault(); items[items.length - 1].focus(); } else if (!event.shiftKey && document.activeElement === items[items.length - 1]) { event.preventDefault(); items[0].focus(); } } }" @keydown.escape.window="close()">
    <button type="button" x-ref="trigger" @click="show()" class="cart-trigger" aria-haspopup="dialog" :aria-expanded="open.toString()" aria-controls="cart-drawer">
        <span class="cart-trigger__icon" aria-hidden="true"><i class="fa-solid fa-bag-shopping"></i></span>
        <span class="cart-trigger__label">Carrito</span>
        @if($count > 0)<span class="cart-trigger__count">{{ $count }}</span>@endif
    </button>
    <template x-teleport="body">
        <div x-cloak x-show="open" class="cart-drawer-layer" @keydown.tab="trap($event)">
            <div class="cart-drawer__backdrop" x-show="open" x-transition.opacity @click="close()"></div>
            <aside id="cart-drawer" x-ref="panel" x-show="open" x-transition:enter="cart-drawer-enter" x-transition:enter-start="cart-drawer-enter-start" x-transition:leave="cart-drawer-leave" x-transition:leave-end="cart-drawer-enter-start" class="cart-drawer" role="dialog" aria-modal="true" aria-labelledby="cart-drawer-title">
                <header class="cart-drawer__header">
                    <div><span class="cart-drawer__eyebrow">TU SELECCIÓN</span><h2 id="cart-drawer-title">Tu carrito <span>{{ $count }}</span></h2><p>{{ $count === 1 ? '1 producto en tu carrito' : $count . ' productos en tu carrito' }}</p></div>
                    <button type="button" x-ref="closeButton" @click="close()" class="cart-drawer__close" aria-label="Cerrar carrito"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
                </header>
                @if($count > 0)
                    <div class="cart-drawer__items">
                        @foreach($cartItems as $item)
                            <article class="cart-drawer__item" wire:key="cart-drawer-{{ $item['product_id'] }}">
                                <div class="cart-drawer__image">@if(!empty($item['image']))<img src="{{ asset('storage/' . $item['image']) }}" alt="">@else<i class="fa-solid fa-box-open" aria-hidden="true"></i>@endif</div>
                                <div class="cart-drawer__item-info"><a href="{{ route('products.show', $item['slug']) }}">{{ $item['name'] }}</a><span>Cantidad: {{ $item['quantity'] }}</span><strong>{{ currency_format($item['price'] * $item['quantity']) }}</strong></div>
                            </article>
                        @endforeach
                    </div>
                    <footer class="cart-drawer__footer"><div class="cart-drawer__subtotal"><span>Subtotal</span><strong>{{ currency_format($total) }}</strong></div><p>Descuentos e impuestos se calculan en el carrito.</p><a class="cart-drawer__primary" href="{{ route('cart.index') }}">Ver carrito y continuar <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a><button type="button" class="cart-drawer__continue" @click="close()">Seguir comprando</button></footer>
                @else
                    <div class="cart-drawer__empty"><span class="cart-drawer__empty-icon"><i class="fa-solid fa-bag-shopping" aria-hidden="true"></i></span><h3>Tu carrito está vacío</h3><p>Explora el catálogo y encuentra lo que necesitas.</p><a class="cart-drawer__primary" href="{{ route('products.index') }}">Explorar productos <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a></div>
                @endif
            </aside>
        </div>
    </template>
</div>
