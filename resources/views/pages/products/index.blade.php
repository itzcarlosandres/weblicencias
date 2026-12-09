@extends('layouts.app')

@section('title', 'Productos | TodoKeys')

@php
    $resolveFilterCategoryIcon = function ($category): string {
        if ($category->icon && \Illuminate\Support\Str::startsWith($category->icon, 'fa-')) {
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

    $resolveFilterBrandIcon = function ($brand): string {
        if ($brand->icon && \Illuminate\Support\Str::startsWith($brand->icon, 'fa-')) {
            return $brand->icon;
        }
        return match (\Illuminate\Support\Str::slug($brand->name)) {
            'microsoft' => 'fa-brands fa-microsoft',
            'playstation' => 'fa-brands fa-playstation',
            'spotify' => 'fa-brands fa-spotify',
            'steam' => 'fa-brands fa-steam',
            'xbox' => 'fa-brands fa-xbox',
            'adobe' => 'fa-solid fa-palette',
            'bitdefender', 'kaspersky', 'norton' => 'fa-solid fa-shield-halved',
            'netflix' => 'fa-solid fa-tv',
            default => 'fa-solid fa-tag',
        };
    };

    $hasActiveFilters = request()->filled('category') || request()->filled('brand') || request()->filled('min_price') || request()->filled('max_price') || request()->filled('search');
@endphp

@section('content')
<div class="bg-[#f5f4f0] min-h-[75vh] py-10" style="font-family: 'Manrope', sans-serif;">
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <!-- Breadcrumb -->
    <nav class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-[#646a72] mb-6">
        <a href="{{ route('home') }}" class="hover:text-[#e8552e] transition-colors">Inicio</a>
        <span>/</span>
        <span class="text-[#12141a]">Productos</span>
    </nav>

    <div class="flex flex-col lg:flex-row gap-8">
        <!-- Sidebar Filters -->
        <aside class="w-full lg:w-68 shrink-0">
            <div class="bg-white rounded-2xl border border-[#dedcd3] p-5 sticky top-28 shadow-[0_18px_38px_-32px_rgba(18,20,26,0.35)]">
                <div class="flex items-center justify-between gap-2 mb-5 pb-4 border-b border-[#eeece6]">
                    <div class="flex items-center gap-2.5">
                        <span class="w-8 h-8 rounded-lg bg-[#fbe9e5] text-[#e8552e] grid place-items-center text-xs">
                            <i class="fa-solid fa-sliders" aria-hidden="true"></i>
                        </span>
                        <h3 class="text-base font-extrabold text-[#12141a] tracking-tight" style="font-family: 'Bricolage Grotesque', sans-serif;">Filtros</h3>
                    </div>
                    @if($hasActiveFilters)
                        <a href="{{ route('products.index') }}" class="text-xs font-bold text-[#e8552e] hover:text-[#b83b1c] transition-colors">Limpiar</a>
                    @endif
                </div>

                <!-- Categories -->
                <div class="mb-6">
                    <h4 class="text-[11px] font-extrabold uppercase tracking-wider text-[#646a72] mb-3">Categorías</h4>
                    <div class="space-y-1">
                        <a href="{{ route('products.index', array_filter(['search' => request('search'), 'sort' => request('sort')])) }}"
                           class="flex items-center justify-between px-2.5 py-2 rounded-xl text-sm transition-colors {{ !request('category') ? 'bg-[#fbe9e5] text-[#b83b1c] font-extrabold' : 'text-[#303236] hover:bg-[#f7f6f2] font-semibold' }}">
                            <span class="flex items-center gap-2.5">
                                <span class="w-7 h-7 rounded-lg grid place-items-center text-xs {{ !request('category') ? 'bg-white text-[#e8552e]' : 'bg-[#f4f3ee] text-[#535862]' }}">
                                    <i class="fa-solid fa-border-all" aria-hidden="true"></i>
                                </span>
                                Todas
                            </span>
                        </a>
                        @foreach($categories as $category)
                        @php $isCatActive = request('category') == $category->slug; @endphp
                        <a href="{{ route('products.index', array_filter(['category' => $category->slug, 'search' => request('search'), 'sort' => request('sort')])) }}"
                           class="flex items-center justify-between gap-2 px-2.5 py-1.5 rounded-xl text-sm transition-colors group {{ $isCatActive ? 'bg-[#fbe9e5] text-[#b83b1c] font-extrabold' : 'text-[#303236] hover:bg-[#f7f6f2] font-semibold' }}">
                            <span class="flex items-center gap-2.5 min-w-0">
                                <span class="w-7 h-7 rounded-lg grid place-items-center text-xs shrink-0 transition-colors {{ $isCatActive ? 'bg-white text-[#e8552e]' : 'bg-[#f4f3ee] text-[#535862] group-hover:text-[#e8552e]' }}">
                                    <i class="{{ $resolveFilterCategoryIcon($category) }}" aria-hidden="true"></i>
                                </span>
                                <span class="truncate">{{ $category->name }}</span>
                            </span>
                            <span class="text-[11px] px-2 py-0.5 rounded-full font-bold shrink-0 {{ $isCatActive ? 'bg-white text-[#b83b1c]' : 'bg-[#f4f3ee] text-[#646a72]' }}" style="font-variant-numeric: tabular-nums;">
                                {{ $category->products_count }}
                            </span>
                        </a>
                        @endforeach
                    </div>
                </div>

                <!-- Price Range -->
                <form method="GET" action="{{ route('products.index') }}" class="mb-6 pt-5 border-t border-[#eeece6]">
                    @foreach(['category', 'brand', 'search', 'sort', 'layout'] as $param)
                        @if(request()->filled($param))
                            <input type="hidden" name="{{ $param }}" value="{{ request($param) }}">
                        @endif
                    @endforeach
                    <h4 class="text-[11px] font-extrabold uppercase tracking-wider text-[#646a72] mb-3">Precio (USD)</h4>
                    <div class="flex gap-2 mb-2.5">
                        <input type="number" name="min_price" min="0" step="any" placeholder="Mín" value="{{ request('min_price') }}" class="w-1/2 px-3 py-2 bg-[#f7f6f2] border border-[#dedcd3] rounded-xl text-sm text-[#12141a] focus:outline-none focus:border-[#e8552e]">
                        <input type="number" name="max_price" min="0" step="any" placeholder="Máx" value="{{ request('max_price') }}" class="w-1/2 px-3 py-2 bg-[#f7f6f2] border border-[#dedcd3] rounded-xl text-sm text-[#12141a] focus:outline-none focus:border-[#e8552e]">
                    </div>
                    <button type="submit" class="w-full py-2 rounded-xl bg-[#12141a] hover:bg-[#e8552e] text-white text-xs font-bold transition-colors cursor-pointer">
                        Aplicar precio
                    </button>
                </form>

                <!-- Brands -->
                @if($brands->count())
                <div class="pt-5 border-t border-[#eeece6]">
                    <h4 class="text-[11px] font-extrabold uppercase tracking-wider text-[#646a72] mb-3">Marcas</h4>
                    <div class="space-y-1">
                        @foreach($brands as $brand)
                        @php $isBrandActive = request('brand') == $brand->slug; @endphp
                        <a href="{{ route('products.index', array_filter(['brand' => $brand->slug, 'category' => request('category'), 'sort' => request('sort')])) }}"
                           class="flex items-center gap-2.5 px-2.5 py-1.5 rounded-xl text-sm transition-colors group {{ $isBrandActive ? 'bg-[#fbe9e5] text-[#b83b1c] font-extrabold' : 'text-[#303236] hover:bg-[#f7f6f2] font-semibold' }}">
                            <span class="w-7 h-7 rounded-lg grid place-items-center text-xs shrink-0 transition-colors {{ $isBrandActive ? 'bg-white text-[#e8552e]' : 'bg-[#f4f3ee] text-[#535862] group-hover:text-[#e8552e]' }}">
                                <i class="{{ $resolveFilterBrandIcon($brand) }}" aria-hidden="true"></i>
                            </span>
                            <span class="truncate">{{ $brand->name }}</span>
                        </a>
                        @endforeach
                    </div>
                </div>
                @endif
            </div>
        </aside>

        <!-- Products Grid -->
        <div class="flex-1 min-w-0">
            <!-- Header -->
            <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-[#12141a] tracking-tight" style="font-family: 'Bricolage Grotesque', sans-serif;">
                        @if(request('search'))
                            Resultados para "{{ request('search') }}"
                        @elseif(request('category'))
                            {{ $categories->where('slug', request('category'))->first()->name ?? 'Productos' }}
                        @else
                            Todos los productos<span class="text-[#e8552e]">.</span>
                        @endif
                    </h1>
                    <p class="text-sm text-[#646a72] mt-1">{{ $products->total() }} productos encontrados</p>
                </div>
                <div class="flex items-center gap-3">
                    <div class="hidden sm:flex items-center gap-1 bg-white border border-[#dedcd3] rounded-xl p-1">
                        <a href="{{ request()->fullUrlWithQuery(['layout' => 'list']) }}" 
                           class="w-8 h-8 flex items-center justify-center rounded-lg transition-colors {{ $layout == 'list' ? 'bg-[#fbe9e5] text-[#e8552e]' : 'text-[#646a72] hover:text-[#12141a] hover:bg-[#f7f6f2]' }}"
                           title="Vista de lista">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path></svg>
                        </a>
                        <a href="{{ request()->fullUrlWithQuery(['layout' => 'grid']) }}" 
                           class="w-8 h-8 flex items-center justify-center rounded-lg transition-colors {{ $layout == 'grid' ? 'bg-[#fbe9e5] text-[#e8552e]' : 'text-[#646a72] hover:text-[#12141a] hover:bg-[#f7f6f2]' }}"
                           title="Vista de cuadrícula">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"></path></svg>
                        </a>
                    </div>
                    <select onchange="window.location.href=this.value" class="px-4 py-2 bg-white border border-[#dedcd3] rounded-xl text-sm font-semibold text-[#12141a] focus:outline-none focus:border-[#e8552e]">
                        <option value="{{ route('products.index', array_merge(request()->query(), ['sort' => 'featured'])) }}" {{ request('sort', 'featured') == 'featured' ? 'selected' : '' }}>Destacados</option>
                        <option value="{{ route('products.index', array_merge(request()->query(), ['sort' => 'price_asc'])) }}" {{ request('sort') == 'price_asc' ? 'selected' : '' }}>Menor Precio</option>
                        <option value="{{ route('products.index', array_merge(request()->query(), ['sort' => 'price_desc'])) }}" {{ request('sort') == 'price_desc' ? 'selected' : '' }}>Mayor Precio</option>
                        <option value="{{ route('products.index', array_merge(request()->query(), ['sort' => 'best_selling'])) }}" {{ request('sort') == 'best_selling' ? 'selected' : '' }}>Más Vendidos</option>
                        <option value="{{ route('products.index', array_merge(request()->query(), ['sort' => 'newest'])) }}" {{ request('sort') == 'newest' ? 'selected' : '' }}>Más Recientes</option>
                    </select>
                </div>
            </div>

            @if($products->count())
            <div class="grid {{ $layout == 'list' ? 'grid-cols-1' : $gridClass }} gap-5">
                @foreach($products as $product)
                @if($layout === 'list')
                    <x-product-card :product="$product" :layout="$layout" />
                @else
                    <x-home-product-card :product="$product" context="catalog" />
                @endif
                @endforeach
            </div>

            <div class="mt-10">
                {{ $products->links() }}
            </div>
            @else
            <div class="text-center py-20">
                <svg class="w-16 h-16 text-gray-500 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <h3 class="text-lg font-semibold text-gray-900 mb-2">No se encontraron productos</h3>
                <p class="text-gray-600">Intenta con otros filtros o términos de búsqueda</p>
            </div>
            @endif
        </div>
    </div>
</div>
</div>

@push('scripts')
<script>
function addToCart(productId) {
    fetch('{{ route("cart.add") }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Accept': 'application/json',
        },
        body: JSON.stringify({ product_id: productId, quantity: 1 })
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            Livewire.dispatch('cartUpdated');
            alert('Producto agregado al carrito');
        }
    });
}
</script>
@endpush
@endsection
