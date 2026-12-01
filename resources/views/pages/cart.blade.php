@extends('layouts.app')
@section('title', 'Tu carrito | TodoKeys')
@section('content')
<div class="cart-page">
    <div class="cart-page__inner">
        <nav class="cart-page__breadcrumb" aria-label="Ruta de navegación"><a href="{{ route('home') }}">Inicio</a><span aria-hidden="true">/</span><span>Carrito</span></nav>
        <header class="cart-page__heading"><div><h1>Tu carrito<span>.</span></h1><p>Revisa tu selección antes de continuar.</p></div><a href="{{ route('products.index') }}"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Seguir comprando</a></header>
        <div id="cart-feedback" class="cart-page__feedback" role="status" aria-live="polite" hidden></div>
        @if(count($cart))
        <div class="cart-page__layout">
            <section class="cart-page__list" aria-labelledby="cart-items-heading">
                @php($itemCount = array_sum(array_column($cart, 'quantity')))
                <div class="cart-page__list-head"><h2 id="cart-items-heading">Tus productos</h2><span>{{ $itemCount }} {{ $itemCount === 1 ? 'artículo' : 'artículos' }}</span></div>
                @foreach($cart as $item)
                <article class="cart-page__item">
                    <a href="{{ route('products.show', $item['slug']) }}" class="cart-page__image">@if(!empty($item['image']))<img src="{{ asset('storage/' . $item['image']) }}" alt="">@else<i class="fa-solid fa-box-open" aria-hidden="true"></i>@endif</a>
                    <div class="cart-page__item-main"><span class="cart-page__item-type">{{ match($item['type'] ?? '') { 'subscription' => 'Suscripción', 'license' => 'Licencia', 'account' => 'Cuenta', default => 'Producto digital' } }}</span><h3><a href="{{ route('products.show', $item['slug']) }}">{{ $item['name'] }}</a></h3><span class="cart-page__digital"><i class="fa-solid fa-bolt" aria-hidden="true"></i> Producto digital</span>
                        <div class="cart-page__item-bottom"><div class="cart-page__quantity" aria-label="Cantidad de {{ $item['name'] }}"><button type="button" onclick="updateQuantity({{ $item['product_id'] }}, {{ $item['quantity'] - 1 }})" aria-label="Reducir cantidad de {{ $item['name'] }}"><i class="fa-solid fa-minus" aria-hidden="true"></i></button><span>{{ $item['quantity'] }}</span><button type="button" onclick="updateQuantity({{ $item['product_id'] }}, {{ $item['quantity'] + 1 }})" aria-label="Aumentar cantidad de {{ $item['name'] }}"><i class="fa-solid fa-plus" aria-hidden="true"></i></button></div><button type="button" class="cart-page__remove" onclick="removeItem({{ $item['product_id'] }})"><i class="fa-regular fa-trash-can" aria-hidden="true"></i> Eliminar</button></div>
                    </div>
                    <div class="cart-page__price"><strong>{{ currency_format($item['price'] * $item['quantity']) }}</strong>@if($item['quantity'] > 1)<small>{{ currency_format($item['price']) }} c/u</small>@endif @if($item['original_price'] > $item['price'])<del>{{ currency_format($item['original_price'] * $item['quantity']) }}</del>@endif</div>
                </article>
                @endforeach
                <div class="cart-page__note"><i class="fa-solid fa-circle-info" aria-hidden="true"></i><span>Los productos digitales se entregan electrónicamente después de la compra.</span></div>
            </section>
            <aside class="cart-page__summary" aria-labelledby="cart-summary-heading"><h2 id="cart-summary-heading">Resumen del pedido</h2><p>Todo listo para continuar.</p>
                <div class="cart-page__coupon">
                    @if($couponCode)<div class="cart-page__coupon-applied"><span><i class="fa-solid fa-tag" aria-hidden="true"></i> {{ $couponCode }}</span><button type="button" onclick="removeCoupon()" aria-label="Quitar cupón">Quitar</button></div>
                    @else<label for="coupon-input">¿Tienes un cupón?</label><form onsubmit="event.preventDefault(); applyCoupon()"><input id="coupon-input" autocomplete="off" placeholder="Código de descuento"><button type="submit">Aplicar</button></form>@endif
                </div>
                <div class="cart-page__totals"><div><span>Subtotal</span><strong>{{ currency_format($subtotal) }}</strong></div>@if($discount > 0)<div class="cart-page__discount"><span>Descuento</span><strong>−{{ currency_format($discount) }}</strong></div>@endif @if($tax > 0)<div><span>Impuestos</span><strong>{{ currency_format($tax) }}</strong></div>@endif<div class="cart-page__total"><span>Total</span><strong>{{ currency_format($total) }}</strong></div></div>
                <a class="cart-page__checkout" href="{{ route('checkout.index') }}">Continuar al pago <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a><div class="cart-page__secure"><i class="fa-solid fa-circle-info" aria-hidden="true"></i> Revisa tu pedido antes de pagar</div>
            </aside>
        </div>
        @else
        <div class="cart-page__empty"><span><i class="fa-solid fa-bag-shopping" aria-hidden="true"></i></span><h2>Tu carrito está vacío</h2><p>Descubre licencias y productos digitales para lo que necesitas.</p><a class="cart-page__checkout" href="{{ route('products.index') }}">Explorar productos <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a></div>
        @endif
        @if($offers->isNotEmpty())
        <section class="cart-page__offers" aria-labelledby="offers-heading"><div class="cart-page__offers-heading"><div><h2 id="offers-heading">Ofertas que podrían interesarte<span>.</span></h2><p>Descubre más productos con precios especiales.</p></div><a href="{{ route('products.index') }}">Ver todos los productos <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a></div>
            <div class="cart-page__offer-grid">@foreach($offers as $offer) @php($referencePrice = $offer->compare_price > $offer->discounted_price ? $offer->compare_price : $offer->price) <article class="cart-page__offer"><a class="cart-page__offer-image" href="{{ route('products.show', $offer->slug) }}">@if($offer->image)<img src="{{ asset('storage/' . $offer->image) }}" alt="">@else<i class="fa-solid fa-box-open" aria-hidden="true"></i>@endif @if($referencePrice > $offer->discounted_price)<span>−{{ round((1 - $offer->discounted_price / $referencePrice) * 100) }}%</span>@endif</a><div class="cart-page__offer-content"><h3><a href="{{ route('products.show', $offer->slug) }}">{{ $offer->name }}</a></h3><div class="cart-page__offer-price"><strong>{{ currency_format($offer->discounted_price) }}</strong>@if($referencePrice > $offer->discounted_price)<del>{{ currency_format($referencePrice) }}</del>@endif</div><form method="POST" action="{{ route('cart.add') }}">@csrf<input type="hidden" name="product_id" value="{{ $offer->id }}"><button type="submit"><i class="fa-solid fa-plus" aria-hidden="true"></i> Añadir al carrito</button></form></div></article>@endforeach</div>
        </section>
        @endif
    </div>
</div>
@push('scripts')
<script>
async function cartRequest(url, method, body) {
    const feedback = document.getElementById('cart-feedback');
    feedback.hidden = true;
    try {
        const response = await fetch(url, { method, headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'Accept': 'application/json' }, body: body ? JSON.stringify(body) : undefined });
        const data = await response.json();
        if (!response.ok || !data.success) throw new Error(data.message || 'No se pudo actualizar el carrito. Inténtalo de nuevo.');
        location.reload();
    } catch (error) { feedback.textContent = error.message || 'No se pudo actualizar el carrito. Inténtalo de nuevo.'; feedback.hidden = false; feedback.scrollIntoView({ block: 'nearest' }); }
}
function updateQuantity(productId, quantity) { cartRequest(@json(route('cart.update')), 'POST', { product_id: productId, quantity }); }
function removeItem(productId) { cartRequest(@json(route('cart.remove')), 'POST', { product_id: productId }); }
function applyCoupon() { const code = document.getElementById('coupon-input').value.trim(); if (!code) { const feedback = document.getElementById('cart-feedback'); feedback.textContent = 'Escribe un código de cupón.'; feedback.hidden = false; return; } cartRequest(@json(route('cart.coupon')), 'POST', { code }); }
function removeCoupon() { cartRequest(@json(route('cart.coupon.remove')), 'DELETE'); }
</script>
@endpush
@endsection
