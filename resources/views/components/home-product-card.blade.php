@props(['product', 'badge' => null, 'context' => 'home'])

@php
    $previousPrice = $product->compare_price > $product->discounted_price
        ? $product->compare_price
        : ($product->price > $product->discounted_price ? $product->price : null);
    $discount = $previousPrice ? round((1 - $product->discounted_price / $previousPrice) * 100) : 0;
    $reviewsCount = $product->approved_reviews_count ?? 0;
@endphp

<article class="home-product-card">
    <div class="home-product-card__media">
        <a class="home-product-card__image-link" href="{{ route('products.show', $product->slug) }}" aria-label="Ver {{ $product->name }}">
            @if($product->image)
                <img src="{{ asset('storage/' . $product->image) }}" alt="{{ $product->name }}" loading="lazy">
            @else
                <span class="home-product-card__pack" aria-hidden="true">
                    <i class="fa-solid fa-box-open"></i><small>TODOKEYS</small><strong>{{ $product->name }}</strong>
                </span>
            @endif
        </a>
        @if($discount > 0)<span class="home-product-card__discount">−{{ $discount }}%</span>@endif
        @if($badge)
            <span class="home-product-card__badge">{{ $badge }}</span>
        @elseif($product->badge && $product->badge->is_active)
            <span class="home-product-card__badge home-product-card__badge--{{ $product->badge->color }}">
                @if($product->badge->image)
                    <img src="{{ asset('storage/' . $product->badge->image) }}" alt="">
                @elseif($product->badge->icon)
                    <i class="{{ $product->badge->icon }}" aria-hidden="true"></i>
                @endif
                <span>{{ $product->badge->name }}</span>
            </span>
        @endif
        <livewire:wishlist-button :product="$product" :key="$context.'-wishlist-'.$product->id.'-'.($badge ?? 'latest')" class="home-product-card__wishlist" />
    </div>
    <div class="home-product-card__content">
        <div class="home-product-card__rating">
            @if($reviewsCount)
                <span aria-hidden="true">★</span> <b>{{ number_format($product->approved_reviews_avg_rating, 1) }}</b> <span class="home-product-card__review-count">({{ $reviewsCount }})</span>
            @else
                <span class="home-product-card__review-count">Sin valoraciones</span>
            @endif
        </div>
        <a class="home-product-card__title" href="{{ route('products.show', $product->slug) }}">{{ $product->name }}</a>
        <p>{{ $product->category?->name ?? 'Licencia digital' }}</p>
    </div>
    <div class="home-product-card__footer">
        <div class="home-product-card__prices">
            <strong>{{ currency_format($product->discounted_price) }}</strong>
            @if($previousPrice)<del>{{ currency_format($previousPrice) }}</del>@else<span aria-hidden="true">&nbsp;</span>@endif
        </div>
        <form method="POST" action="{{ route('cart.add') }}">
            @csrf
            <input type="hidden" name="product_id" value="{{ $product->id }}">
            <input type="hidden" name="quantity" value="1">
            <button type="submit" onclick="addCardToCart(event, {{ $product->id }}, this)"><i class="fa-solid fa-cart-shopping" aria-hidden="true"></i> Añadir al carrito</button>
        </form>
    </div>
</article>
