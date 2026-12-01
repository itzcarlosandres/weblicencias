@php
    $categoryCards = $categories->sortBy(fn ($category) => match ($category->slug) { 'windows' => -2, 'office' => -1, default => $category->order ?? 0 })->values();
    $categoryIcons = ['windows' => 'fa-brands fa-windows', 'office' => 'fa-solid fa-table-cells-large', 'software' => 'fa-solid fa-laptop-code', 'antivirus' => 'fa-solid fa-shield-halved', 'juegos' => 'fa-solid fa-gamepad', 'steam' => 'fa-brands fa-steam', 'xbox' => 'fa-brands fa-xbox', 'playstation' => 'fa-brands fa-playstation', 'gift-cards' => 'fa-solid fa-gift', 'streaming' => 'fa-solid fa-tv'];
@endphp
@if($categoryCards->isNotEmpty())
<section class="home-categories" aria-labelledby="home-categories-heading">
    <div class="home-categories__heading">
        <h2 id="home-categories-heading">Compra por categoría</h2>
        <a href="{{ route('products.index') }}">Todos los productos <span aria-hidden="true">→</span></a>
    </div>
    <div class="home-categories__grid">
        @foreach($categoryCards as $category)
            @php
                $icon = $categoryIcons[$category->slug] ?? ($category->icon && Str::startsWith($category->icon, 'fa-') ? $category->icon : 'fa-solid fa-layer-group');
                $minimumPrice = $category->products->min(fn ($product) => $product->discounted_price);
            @endphp
            <a class="home-category-card {{ $loop->index < 2 ? 'home-category-card--featured home-category-card--'.($loop->index === 0 ? 'dark' : 'coral') : '' }}" href="{{ route('products.index', ['category' => $category->slug]) }}">
                <i class="home-category-card__watermark {{ $icon }}" aria-hidden="true"></i>
                <div class="home-category-card__top"><span class="home-category-card__icon"><i class="{{ $icon }}" aria-hidden="true"></i></span><span>{{ $category->products_count }} {{ $category->products_count === 1 ? 'producto' : 'productos' }}</span></div>
                <div class="home-category-card__body"><h3>{{ $category->name }}</h3>@if($category->description)<p>{{ $category->description }}</p>@endif
                    <div class="home-category-card__bottom">@if($minimumPrice !== null)<span>desde <strong>{{ currency_format($minimumPrice) }}</strong></span>@else<span>Explorar categoría</span>@endif<span class="home-category-card__action">Comprar <span aria-hidden="true">→</span></span></div>
                </div>
            </a>
        @endforeach
    </div>
</section>
@endif
