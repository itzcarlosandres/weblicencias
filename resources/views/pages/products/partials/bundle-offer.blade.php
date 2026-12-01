@php
    $bundleProduct = $relatedProducts->first(fn ($item) => $item->is_active && $item->stock > 0);
@endphp

@if($bundleProduct && $product->stock > 0)
    @php
        $combinedPrice = $product->discounted_price + $bundleProduct->discounted_price;
        $bundlePrice = round($product->discounted_price * 0.85, 2) + round($bundleProduct->discounted_price * 0.85, 2);
    @endphp
    <section class="bundle-offer" aria-labelledby="bundle-title">
        <h2 id="bundle-title">Ofertas de paquetes exclusivos</h2>
        <div class="bundle-offer__layout">
            <div class="bundle-offer__products">
                @foreach([$product, $bundleProduct] as $bundleItem)
                    <div class="bundle-offer__item">
                        <span class="bundle-offer__check" aria-hidden="true"><i class="fa-solid fa-check"></i></span>
                        <div class="bundle-offer__image">
                            @if($bundleItem->image)
                                <img src="{{ asset('storage/' . $bundleItem->image) }}" alt="" loading="lazy">
                            @else
                                <i class="fa-solid fa-box-open" aria-hidden="true"></i>
                            @endif
                        </div>
                        <div class="bundle-offer__description">
                            <span>{{ $loop->first ? 'Este artículo' : 'Complemento' }}</span>
                            <a href="{{ route('products.show', $bundleItem->slug) }}">{{ $bundleItem->name }}</a>
                        </div>
                        <strong class="bundle-offer__item-price">{{ currency_format($bundleItem->discounted_price) }}</strong>
                    </div>
                    @if($loop->first)<span class="bundle-offer__plus" aria-hidden="true">+</span>@endif
                @endforeach
            </div>
            <div class="bundle-offer__summary">
                <span class="bundle-offer__label">Total · 2 artículos</span>
                <strong class="bundle-offer__total">{{ currency_format($bundlePrice) }}</strong>
                <del>{{ currency_format($combinedPrice) }}</del>
                <span class="bundle-offer__saving">15 % de descuento en el paquete</span>
                <button type="button" onclick="addBundleToCart(this, {{ $product->id }}, {{ $bundleProduct->id }})">Añadir ambos al carrito</button>
                <p id="bundle-cart-status" role="status" aria-live="polite"></p>
            </div>
        </div>
    </section>
@endif
