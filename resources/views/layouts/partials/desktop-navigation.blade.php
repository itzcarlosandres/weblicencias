@php
    $activeCurrency = session('currency', 'USD');
    $navCategories = \App\Models\Category::roots()->active()->orderBy('order')
        ->withCount(['products' => fn ($q) => $q->where('is_active', true)])
        ->with(['children' => fn ($q) => $q->active()->orderBy('order')->withCount(['products' => fn ($q) => $q->where('is_active', true)]),
            'products' => fn ($q) => $q->active()->orderByDesc('sold_count')->latest()->limit(5)])
        ->get();
    $resolveCategoryIcon = function ($category): string {
        if ($category->icon && Str::startsWith($category->icon, 'fa-')) {
            return $category->icon;
        }

        return match ($category->slug) {
            'software' => 'fa-solid fa-laptop-code',
            'windows' => 'fa-brands fa-windows',
            'office' => 'fa-solid fa-file-lines',
            'antivirus' => 'fa-solid fa-shield-halved',
            'juegos' => 'fa-solid fa-gamepad',
            'steam' => 'fa-brands fa-steam',
            'xbox' => 'fa-brands fa-xbox',
            'playstation' => 'fa-brands fa-playstation',
            'gift-cards' => 'fa-solid fa-gift',
            'streaming' => 'fa-solid fa-tv',
            default => 'fa-solid fa-layer-group',
        };
    };
@endphp
@php
    $brandText = \App\Models\Setting::get('logo_text') ?: $siteName;
    $brandIcon = \App\Models\Setting::get('logo_icon', \App\Support\BrandIconCatalog::DEFAULT_ICON);
    $brandMode = \App\Models\Setting::get('logo_mode') ?: ($siteLogo ? 'image' : 'icon_text');
@endphp
<div class="store-navigation__main">
    <button type="button" class="store-navigation__mobile-toggle" @click="mobileOpen = !mobileOpen" :aria-expanded="mobileOpen.toString()" aria-label="Abrir menú"><i class="fa-solid fa-bars" aria-hidden="true"></i></button>
    <a href="{{ route('home') }}" class="store-navigation__brand" aria-label="{{ $brandText }}, inicio">
        @if($siteLogo && $brandMode === 'image')
            <img src="{{ asset('storage/settings/' . $siteLogo) }}" alt="{{ $brandText }}">
        @elseif($siteLogo && $brandMode === 'image_text')
            <img src="{{ asset('storage/settings/' . $siteLogo) }}" alt="">
            <span>{{ $brandText }}</span>
        @else
            <span class="store-navigation__brand-icon">{!! \App\Support\BrandIconCatalog::svg($brandIcon, 18) !!}</span>
            <span>{{ $brandText }}</span>
        @endif
    </a>
    <div class="store-navigation__search" x-data="storeSearch()" @click.outside="open = false" @keydown.escape.stop="open = false">
        <form action="{{ route('products.index') }}" method="GET" role="search">
            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
            <input type="search" name="search" aria-label="Buscar productos" placeholder="Busca en TodoKeys..." autocomplete="off" x-model="query" @input.debounce.300ms="fetchResults()" @focus="open = true">
            <button type="submit">Buscar</button>
        </form>
        <div x-cloak x-show="open && query.length >= 2" class="store-navigation__results" aria-live="polite">
            <template x-if="loading"><p>Buscando productos...</p></template>
            <template x-if="!loading && failed"><p>No se pudo buscar. Inténtalo de nuevo.</p></template>
            <template x-if="!loading && !failed && results.length === 0"><p>No encontramos productos.</p></template>
            <template x-for="product in results" :key="product.id">
                <a class="store-navigation__search-result" :href="product.url" x-data="{ imageFailed: false }">
                    <span class="store-navigation__search-image" aria-hidden="true">
                        <img x-show="product.image_url && !imageFailed" :src="product.image_url || null" alt="" x-on:error="imageFailed = true">
                        <i x-cloak x-show="!product.image_url || imageFailed" class="fa-solid fa-box-open"></i>
                    </span>
                    <span class="store-navigation__search-name" x-text="product.name"></span>
                    <strong x-text="product.formatted_price"></strong>
                </a>
            </template>
            <a x-show="results.length" :href="'{{ route('products.index') }}?search=' + encodeURIComponent(query)">Ver todos los resultados →</a>
        </div>
    </div>
    <div class="store-navigation__actions">
        <button type="button" class="store-navigation__icon-action store-navigation__mobile-search" @click="searchOpen = !searchOpen" :aria-expanded="searchOpen.toString()" aria-label="Buscar"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i></button>
        <div class="store-navigation__dropdown" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.stop="open = false">
            <button type="button" class="store-navigation__action store-navigation__action--currency" @click="open = !open" :aria-expanded="open.toString()" aria-label="Cambiar moneda"><i class="fa-solid fa-globe" aria-hidden="true"></i><span>{{ $activeCurrency }}</span><i class="fa-solid fa-chevron-down store-navigation__chevron" aria-hidden="true"></i></button>
            <div x-cloak x-show="open" x-transition.opacity class="store-navigation__action-menu">@foreach(['USD' => 'USD ($)', 'COP' => 'COP ($)', 'MXN' => 'MXN ($)', 'EUR' => 'EUR (€)'] as $code => $label)<a href="?currency={{ $code }}" @if($activeCurrency === $code) aria-current="true" @endif>{{ $label }}</a>@endforeach</div>
        </div>
        @auth
        <div class="store-navigation__dropdown store-navigation__account" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.stop="open = false">
            <button type="button" class="store-navigation__action" @click="open = !open" :aria-expanded="open.toString()"><i class="fa-regular fa-user" aria-hidden="true"></i><span>Mi cuenta</span><i class="fa-solid fa-chevron-down store-navigation__chevron" aria-hidden="true"></i></button>
            <div x-cloak x-show="open" x-transition.opacity class="store-navigation__action-menu"><a href="{{ route('customer.dashboard') }}">Panel de control</a><a href="{{ route('customer.profile') }}">Mi perfil</a><a href="{{ route('customer.orders') }}">Mis pedidos</a><a href="{{ route('customer.wishlist') }}">Favoritos</a><form method="POST" action="{{ route('logout') }}">@csrf<button type="submit">Cerrar sesión</button></form></div>
        </div>
        @else
        <a class="store-navigation__action store-navigation__account" href="{{ route('login') }}"><i class="fa-regular fa-user" aria-hidden="true"></i><span>Ingresar</span></a>
        @endauth
        <div class="store-navigation__cart"><livewire:layout.cart-dropdown /></div>
    </div>
</div>
<div class="store-navigation__categories" x-data="{ active: null }" @mouseleave="if (!$el.contains(document.activeElement)) active = null" @focusout="if (!$el.contains($event.relatedTarget)) active = null" @keydown.escape.window="active = null" @click.outside="active = null">
    <div class="store-navigation__category-inner"><nav aria-label="Categorías de productos">
        @foreach($navCategories->take(6) as $category)
        <div class="store-navigation__category-item" @mouseenter="active = {{ $category->id }}">
            <button type="button" @click="active = active === {{ $category->id }} ? null : {{ $category->id }}" :aria-expanded="(active === {{ $category->id }}).toString()" aria-controls="category-menu-{{ $category->id }}">
                <i class="{{ $resolveCategoryIcon($category) }}" aria-hidden="true"></i>
                {{ $category->name }} <i class="fa-solid fa-chevron-down store-navigation__chevron" aria-hidden="true"></i>
            </button>
        </div>
        @endforeach
        <a href="{{ route('products.index') }}"><i class="fa-solid fa-border-all" aria-hidden="true"></i> Todos los productos</a>
        <a href="{{ route('blog.index') }}"><i class="fa-solid fa-newspaper" aria-hidden="true"></i> Blog</a>
    </nav></div>
    @foreach($navCategories->take(6) as $category)
    <div id="category-menu-{{ $category->id }}" x-cloak x-show="active === {{ $category->id }}" class="store-navigation__mega-wrap">
        <div class="store-navigation__mega">
            <div class="store-navigation__mega-section"><div class="store-navigation__mega-title"><span><i class="{{ $resolveCategoryIcon($category) }}" aria-hidden="true"></i></span><div><strong>{{ $category->name }}</strong><small>{{ $category->products_count }} productos</small></div></div><p>Comprar por categoría</p>
                @foreach($category->children as $child)<a href="{{ route('products.index', ['category' => $child->slug]) }}"><span class="store-navigation__child-icon"><i class="{{ $resolveCategoryIcon($child) }}" aria-hidden="true"></i></span><span class="store-navigation__child-name">{{ $child->name }}</span><small>{{ $child->products_count }}</small></a>@endforeach
                <a class="store-navigation__all" href="{{ route('products.index', ['category' => $category->slug]) }}">Ver todo {{ $category->name }} →</a>
            </div>
            <div class="store-navigation__mega-section"><p>Productos destacados</p>
                @forelse($category->products as $product)<a class="store-navigation__mega-product" href="{{ route('products.show', $product->slug) }}"><span>@if($product->image)<img src="{{ asset('storage/' . $product->image) }}" alt="" loading="lazy">@else<i class="fa-solid fa-box-open" aria-hidden="true"></i>@endif</span><strong>{{ $product->name }}</strong></a>@empty <span class="store-navigation__empty">Explora todos los productos de esta categoría.</span>@endforelse
            </div>
            <div class="store-navigation__mega-feature">
                @if($featuredProduct = $category->products->first())
                    <span>Selección destacada</span>
                    <a class="store-navigation__feature-link" href="{{ route('products.show', $featuredProduct->slug) }}">
                        <span class="store-navigation__feature-image">@if($featuredProduct->image)<img src="{{ asset('storage/' . $featuredProduct->image) }}" alt="" loading="lazy">@else<i class="fa-solid fa-box-open" aria-hidden="true"></i>@endif</span>
                        <strong>{{ $featuredProduct->name }}</strong>
                        <span class="store-navigation__feature-price">{{ currency_format($featuredProduct->discounted_price) }}</span>
                        <span class="store-navigation__feature-cta">Ver producto <span aria-hidden="true">→</span></span>
                    </a>
                @else
                    <span>Encuentra tu producto</span><strong>{{ $category->name }}</strong><p>Descubre las opciones disponibles para ti.</p><a href="{{ route('products.index', ['category' => $category->slug]) }}">Explorar categoría →</a>
                @endif
            </div>
        </div>
    </div>
    @endforeach
</div>
<script>
function storeSearch() {
    return { query: '', results: [], open: false, loading: false, failed: false, request: null,
        async fetchResults() {
            if (this.request) this.request.abort();
            const search = this.query.trim();
            if (search.length < 2) { this.results = []; this.loading = false; this.failed = false; return; }
            this.request = new AbortController(); this.loading = true; this.failed = false;
            try { const response = await fetch('{{ route('products.live-search') }}?q=' + encodeURIComponent(search), { signal: this.request.signal }); if (!response.ok) throw new Error('search'); const results = await response.json(); if (this.query.trim() === search) { this.results = results; this.open = true; } }
            catch (error) { if (error.name !== 'AbortError') { this.results = []; this.failed = true; } }
            finally { if (this.query.trim() === search) this.loading = false; }
        }
    };
}
</script>
