@extends('layouts.app')

@section('title', $product->meta_title ?: $product->name . ' | TodoKeys')
@section('description', $product->meta_description ?: Str::limit(strip_tags($product->description), 160))

@section('content')



@php
    $pageMaxWidth = \App\Models\Setting::get('product_page_max_width', 'max-w-7xl');
    $collapseHeight = (int) \App\Models\Setting::get('product_description_collapse_height', '200');
    $isCollapseEnabled = $collapseHeight > 0;
@endphp

<div class="product-detail {{ $pageMaxWidth }} mx-auto px-4 sm:px-6 lg:px-8 py-6">
    <!-- Breadcrumb -->
    <nav class="flex items-center gap-2 text-[11px] text-[#646a72] mb-6 font-semibold uppercase tracking-wider overflow-x-auto whitespace-nowrap scrollbar-hide pb-1" aria-label="Ruta de navegación">
        <a href="{{ route('home') }}" class="shrink-0 hover:text-[#e8552e] transition-colors">Inicio</a>
        <span class="shrink-0" aria-hidden="true">></span>
        <a href="{{ route('products.index') }}" class="shrink-0 hover:text-[#e8552e] transition-colors">Productos</a>
        <span class="shrink-0" aria-hidden="true">></span>
        @if($product->category)
        <a href="{{ route('products.index', ['category' => $product->category->slug]) }}" class="shrink-0 hover:text-[#e8552e] transition-colors">{{ $product->category->name }}</a>
        <span class="shrink-0" aria-hidden="true">></span>
        @endif
        <span class="shrink-0 text-[#12141a]">{{ $product->name }}</span>
    </nav>

    <section class="product-detail__hero" aria-label="Detalles del producto">
    <!-- Main Header -->
    <div class="product-detail__heading mb-6 flex justify-between items-start">
        <div>
            <div class="product-detail__eyebrow">
                @if($product->brand)
                <span class="product-detail__brand">
                    @if($product->brand->logo)
                        <img src="{{ asset('storage/' . $product->brand->logo) }}" alt="" class="product-detail__brand-logo">
                    @elseif(\Illuminate\Support\Str::slug($product->brand->name) === 'microsoft')
                        <svg class="product-detail__brand-logo" viewBox="0 0 24 24" aria-hidden="true"><path fill="#f25022" d="M1 1h10v10H1z"/><path fill="#7fba00" d="M13 1h10v10H13z"/><path fill="#00a4ef" d="M1 13h10v10H1z"/><path fill="#ffb900" d="M13 13h10v10H13z"/></svg>
                    @elseif($product->brand->icon && preg_match('/\Afa-(?:brands|solid|regular) fa-[a-z0-9-]+\z/', $product->brand->icon))
                        <i class="{{ $product->brand->icon }}" aria-hidden="true"></i>
                    @else
                        @php $brandIcon = match (\Illuminate\Support\Str::slug($product->brand->name)) { 'bitdefender', 'kaspersky', 'norton' => 'fa-solid fa-shield-halved', 'xbox' => 'fa-brands fa-xbox', 'playstation' => 'fa-brands fa-playstation', 'steam' => 'fa-brands fa-steam', 'spotify' => 'fa-brands fa-spotify', default => 'fa-solid fa-tag' }; @endphp
                        <i class="{{ $brandIcon }}" aria-hidden="true"></i>
                    @endif
                    {{ $product->brand->name }}
                </span>
                @endif
                @php $instantDelivery = in_array(strtolower(\Illuminate\Support\Str::ascii(trim($product->delivery_time ?? ''))), ['instantanea', 'inmediata'], true); @endphp
                <span class="product-detail__availability {{ $product->stock > 0 ? '' : 'product-detail__availability--out' }}"><span aria-hidden="true"></span>{{ $product->stock > 0 ? ($instantDelivery ? 'En stock · entrega inmediata' : 'En stock') : 'Agotado temporalmente' }}</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-bold text-gray-900 mb-2 leading-tight max-w-4xl">{{ $product->name }}</h1>
            <div class="product-detail__rating flex items-center gap-4 text-sm text-gray-600">
                <div class="flex items-center gap-1">
                    <div class="flex text-yellow-400">
                        @php
                            $reviewsCount = $product->reviews->count();
                            $avgRating = $reviewsCount > 0 ? round($product->reviews->avg('rating'), 1) : 0.0;
                            
                            if ($avgRating >= 4.5) $ratingText = 'Excelente';
                            elseif ($avgRating >= 4.0) $ratingText = 'Muy Bueno';
                            elseif ($avgRating >= 3.0) $ratingText = 'Bueno';
                            elseif ($avgRating > 0) $ratingText = 'Regular';
                            else $ratingText = 'Sin Calificar';
                        @endphp
                        
                        @for($i = 1; $i <= 5; $i++)
                        <svg class="w-4 h-4 fill-current {{ $i <= round($avgRating) ? 'text-amber-400' : 'text-gray-300' }}" viewBox="0 0 20 20" aria-hidden="true">
                            <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                        </svg>
                        @endfor
                    </div>
                    <span class="font-bold text-gray-900">{{ $avgRating > 0 ? number_format($avgRating, 1) : '0.0' }}</span>
                </div>
                <span>({{ $reviewsCount }} reseñas)</span>
                <span class="text-gray-300">|</span>
                <span>{{ $ratingText }}</span>
            </div>
        </div>
    </div>

    <!-- 3 Column Layout -->
    <div class="flex flex-col lg:flex-row gap-6">
        <!-- Col 1: Image -->        <div class="w-full lg:w-[320px] shrink-0">
            <div class="relative rounded-2xl overflow-hidden shadow-sm border border-gray-200 bg-white aspect-[3/4] flex items-center justify-center">
                @if($product->image)
                    <img src="{{ asset('storage/' . $product->image) }}" alt="{{ $product->name }}" class="w-full h-full object-cover">
                @else
                    <!-- Mockup de portada -->
                    <div class="absolute inset-0 flex flex-col items-center justify-center p-6 text-center">
                        @if($product->brand && $product->brand->logo)
                            <img src="{{ asset('storage/' . $product->brand->logo) }}" class="w-20 h-20 object-contain mb-4 filter drop-shadow-lg">
                        @else
                            <div class="w-24 h-24 mb-4 bg-white/10 rounded-full flex items-center justify-center text-5xl backdrop-blur-sm border border-white/20">
                                {{ $product->category->icon ?? '🎮' }}
                            </div>
                        @endif
                        <h2 class="text-white font-black text-2xl uppercase tracking-widest leading-tight text-shadow-sm">{{ $product->name }}</h2>
                        <div class="mt-4 text-[10px] font-bold text-white/70 uppercase tracking-[0.2em]">{{ $product->platform ?? 'PC / GLOBAL' }}</div>
                    </div>
                @endif
            </div>
        </div>

        <!-- Col 2: Info (Middle) -->
        <div class="product-detail__info flex-1 min-w-0">
            @include('pages.products.partials.product-specifications', ['product' => $product])
            @include('pages.products.partials.bundle-offer', ['product' => $product, 'relatedProducts' => $relatedProducts])
        </div>

        <!-- Col 3: Buy Box (Right side) -->
        <div class="w-full lg:w-[320px] shrink-0">
            <div class="product-detail__buy bg-white rounded-2xl border border-blue-200 shadow-[0_8px_30px_rgb(0,0,0,0.08)] p-6 sticky top-24">
                @if(($weeklySales ?? 0) >= 5)
                    <div class="product-detail__demand"><svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="22 7 13.5 15.5 8.5 10.5 2 17"/><polyline points="16 7 22 7 22 13"/></svg><span>En alta demanda esta semana</span></div>
                @endif
                <div class="flex items-start justify-between mb-2">
                    <span class="product-detail__price-label">Precio del producto</span>
                    <livewire:wishlist-button :product="$product" :key="'wishlist-'.$product->id" class="product-detail__save" />
                </div>
                
                <div class="mb-6">
                    <div class="flex flex-wrap items-baseline gap-x-2 gap-y-1">
                        <span class="text-3xl font-black text-gray-900">{{ currency_format($product->discounted_price) }}</span>
                        @if($product->has_discount)
                        @php
                            $strikePrice = ($product->compare_price && $product->compare_price > $product->price)
                                ? $product->compare_price
                                : null;
                            $pct = $strikePrice ? (1 - $product->discounted_price / $strikePrice) * 100 : 0;
                        @endphp
                        @if($strikePrice)
                        <span class="text-sm text-gray-400 line-through">{{ currency_format($strikePrice) }}</span>
                        @endif
                        @if($pct > 0)
                        <span class="shrink-0 whitespace-nowrap text-xs font-bold text-red-500 bg-red-50 px-1.5 py-0.5 rounded">-{{ round($pct) }}%</span>
                        @endif
                        @endif
                    </div>
                    
                    @php
                        $cashbackPercentage = (float) \App\Models\Setting::get('cashback_percentage', '3');
                        $cashbackAmount = $product->discounted_price * ($cashbackPercentage / 100);
                    @endphp
                    @if($cashbackAmount > 0)
                    <div class="mt-3 flex items-center gap-2.5 text-[12px] font-medium text-emerald-700 bg-emerald-50 px-3 py-2.5 rounded-xl border border-emerald-200/60 shadow-sm">
                        <div class="w-7 h-7 rounded-full bg-emerald-100 flex items-center justify-center shrink-0">
                            <i class="fa-solid fa-wallet text-emerald-500 animate-[bounce_2s_infinite]"></i>
                        </div>
                        <div class="leading-tight">
                            Compra y gana <strong class="text-emerald-800 text-[13px]">${{ number_format($cashbackAmount, 2) }}</strong> de Cashback <span class="opacity-70 text-[10px]">({{ $cashbackPercentage }}%)</span>
                        </div>
                    </div>
                    @endif
                </div>

                <div class="space-y-3 mb-6">
                    <p id="product-cart-status" class="product-detail__status" role="status" aria-live="polite"></p>
                    @if($product->stock > 0)
                    <div class="product-detail__quantity">
                        <label for="product-quantity">Cantidad</label>
                        <div class="product-detail__stepper">
                            <button type="button" aria-label="Reducir cantidad" onclick="changeProductQuantity(-1)">−</button>
                            <input id="product-quantity" type="number" min="1" max="{{ $product->stock }}" value="1" inputmode="numeric">
                            <button type="button" aria-label="Aumentar cantidad" onclick="changeProductQuantity(1)">+</button>
                        </div>
                    </div>
                    <button onclick="addToCart(this, {{ $product->id }})" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm py-3.5 px-4 rounded-xl transition-colors shadow-sm shadow-blue-600/30 flex items-center justify-center gap-2">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                        Añadir al carrito
                    </button>
                    <button type="button" onclick="addToCart(this, {{ $product->id }}, true)" class="product-detail__buy-now"><i class="fa-solid fa-bolt" aria-hidden="true"></i> Comprar ahora</button>
                    <p class="product-detail__checkout-note">Continuarás al pago con los productos de tu carrito.</p>
                    @else
                    <div class="bg-red-50 text-red-600 p-3 rounded-lg text-sm font-bold text-center border border-red-100 mb-3">
                        <i class="fa-solid fa-triangle-exclamation mr-1"></i> Agotado temporalmente
                    </div>
                    @if(session('success'))
                    <div class="bg-green-50 text-green-700 p-3 rounded-lg text-sm font-medium border border-green-100 mb-3 flex items-start gap-2 shadow-sm">
                        <i class="fa-solid fa-circle-check mt-0.5"></i>
                        <span>{{ session('success') }}</span>
                    </div>
                    @else
                    <form action="{{ route('waitlist.store') }}" method="POST" class="mt-2">
                        @csrf
                        <input type="hidden" name="product_id" value="{{ $product->id }}">
                        <p class="text-[11px] text-gray-500 mb-2 font-medium">Déjanos tu email y te avisaremos cuando haya stock disponible:</p>
                        <div class="flex flex-col gap-2">
                            <input type="email" name="email" required placeholder="tu@email.com" value="{{ auth()->check() ? auth()->user()->email : '' }}" class="w-full border-gray-200 rounded-lg text-sm px-3 py-2.5 focus:border-blue-500 focus:ring-blue-500 shadow-sm">
                            <button type="submit" class="w-full bg-gray-900 hover:bg-gray-800 text-white font-bold text-sm py-2.5 px-4 rounded-lg transition-colors flex items-center justify-center gap-2">
                                <i class="fa-regular fa-bell"></i> Notificarme
                            </button>
                        </div>
                    </form>
                    @endif
                    @endif
                </div>

                <ul class="product-detail__assurances" aria-label="Entrega y garantía">
                    <li><span class="product-detail__assurance-icon" aria-hidden="true"><i class="fa-regular fa-envelope"></i></span><span>Entrega digital con aviso por correo</span></li>
                    @if((int) $product->warranty_days > 0)
                    <li><span class="product-detail__assurance-icon" aria-hidden="true"><i class="fa-solid fa-shield-halved"></i></span><span>Garantía de activación de {{ $product->warranty_days }} {{ (int) $product->warranty_days === 1 ? 'día' : 'días' }}</span></li>
                    @endif
                    <li><span class="product-detail__assurance-icon" aria-hidden="true"><i class="fa-solid fa-rotate"></i></span><span>Reemplazo o reembolso <a href="{{ route('legal.refunds') }}">según condiciones</a></span></li>
                </ul>
            </div>
        </div>
    </div>
    </section>


    @if($relatedProducts->isNotEmpty())
    @php
        $resolveRelatedIcon = function ($item): string {
            $hint = strtolower($item->name . ' ' . ($item->category->slug ?? ''));
            return match (true) {
                str_contains($hint, 'windows') => 'fa-brands fa-windows',
                str_contains($hint, 'office') || str_contains($hint, '365') => 'fa-solid fa-file-lines',
                str_contains($hint, 'steam') => 'fa-brands fa-steam',
                str_contains($hint, 'xbox') => 'fa-brands fa-xbox',
                str_contains($hint, 'playstation') => 'fa-brands fa-playstation',
                str_contains($hint, 'spotify') => 'fa-brands fa-spotify',
                str_contains($hint, 'netflix') || str_contains($hint, 'streaming') => 'fa-solid fa-tv',
                str_contains($hint, 'adobe') || str_contains($hint, 'photoshop') || str_contains($hint, 'creative') => 'fa-solid fa-palette',
                str_contains($hint, 'antivirus') || str_contains($hint, 'norton') || str_contains($hint, 'kaspersky') || str_contains($hint, 'bitdefender') => 'fa-solid fa-shield-halved',
                str_contains($hint, 'gift') => 'fa-solid fa-gift',
                default => 'fa-solid fa-key',
            };
        };
    @endphp
    <section class="related-products" aria-labelledby="related-products-heading"
        x-data="{
            canPrev: false,
            canNext: true,
            updateControls() {
                const rail = this.$refs.rail;
                if (!rail) return;
                this.canPrev = rail.scrollLeft > 4;
                this.canNext = rail.scrollLeft + rail.clientWidth < rail.scrollWidth - 4;
            },
            slide(dir) {
                const rail = this.$refs.rail;
                if (!rail) return;
                const step = Math.max(260, rail.clientWidth * 0.72);
                rail.scrollBy({ left: dir * step, behavior: 'smooth' });
            }
        }"
        x-init="$nextTick(() => updateControls())"
        @resize.window.debounce.150ms="updateControls()">
        <div class="related-products__header">
            <h3 id="related-products-heading" class="related-products__title">Quizás también te interese</h3>
            <div class="related-products__controls">
                <button type="button" class="related-products__nav" @click="slide(-1)" :disabled="!canPrev" aria-label="Productos anteriores">
                    <i class="fa-solid fa-chevron-left text-xs" aria-hidden="true"></i>
                </button>
                <button type="button" class="related-products__nav" @click="slide(1)" :disabled="!canNext" aria-label="Siguientes productos">
                    <i class="fa-solid fa-chevron-right text-xs" aria-hidden="true"></i>
                </button>
            </div>
        </div>

        <div class="related-products__rail" x-ref="rail" @scroll.passive="updateControls()">
            @foreach($relatedProducts as $relatedProduct)
            <a href="{{ route('products.show', $relatedProduct->slug) }}" class="related-products__card">
                <div class="related-products__media">
                    @if($relatedProduct->image)
                        <img src="{{ asset('storage/' . $relatedProduct->image) }}" alt="{{ $relatedProduct->name }}" loading="lazy">
                    @else
                        <div class="related-products__pack" aria-hidden="true">
                            <i class="{{ $resolveRelatedIcon($relatedProduct) }}"></i>
                            <span>{{ $relatedProduct->category->name ?? 'Licencia' }}</span>
                        </div>
                    @endif
                    @if($relatedProduct->has_discount && $relatedProduct->effective_discount > 0)
                        <span class="related-products__discount">-{{ round($relatedProduct->effective_discount) }}%</span>
                    @endif
                </div>
                <span class="related-products__category">{{ $relatedProduct->category->name ?? 'Licencia digital' }}</span>
                <h4 class="related-products__name">{{ $relatedProduct->name }}</h4>
                <div class="related-products__footer">
                    <div class="related-products__prices">
                        @if($relatedProduct->has_discount && $relatedProduct->effective_discount > 0)
                            <del>{{ currency_format($relatedProduct->price) }}</del>
                        @endif
                        <strong>{{ currency_format($relatedProduct->discounted_price) }}</strong>
                    </div>
                    <span class="related-products__cta" aria-hidden="true">
                        <i class="fa-solid fa-arrow-right"></i>
                    </span>
                </div>
            </a>
            @endforeach
        </div>
    </section>
    @endif

    <!-- Sobre este producto -->
    <div class="mt-16 bg-white rounded-2xl border border-gray-200 overflow-hidden shadow-sm" x-data="{ expanded: false }">
        <div class="p-6">
            <h2 class="text-2xl font-bold text-gray-900 mb-6">Sobre este producto</h2>
            
            <div class="bg-yellow-50 border border-yellow-200 rounded-xl p-4 flex gap-4 mb-8">
                <div class="mt-1">
                    <svg class="w-6 h-6 text-yellow-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
                <div>
                    <h4 class="font-bold text-gray-900 text-sm mb-1">Importante</h4>
                    <div class="text-sm text-gray-700 prose prose-sm max-w-none">
                        @if($product->important_note)
                            {!! $product->important_note !!}
                        @else
                            <p>Revisa los requisitos y las condiciones de activación antes de comprar.</p>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Contenedor colapsable -->
            @if($isCollapseEnabled)
                <div class="relative transition-all duration-500 overflow-hidden" 
                     style="max-height: {{ $collapseHeight }}px;"
                     :style="expanded ? 'max-height: 10000px' : 'max-height: {{ $collapseHeight }}px'">
                    <div class="prose prose-sm max-w-none text-gray-600 leading-relaxed">
                        {!! $product->description !!}
                    </div>
                    
                    <!-- Degradado de desvanecimiento (Solo visible al estar colapsado) -->
                    <div class="absolute bottom-0 left-0 right-0 h-24 bg-gradient-to-t from-white via-white/90 to-transparent pointer-events-none transition-opacity duration-300"
                         style="opacity: 1;"
                         :style="expanded ? 'opacity: 0;' : 'opacity: 1;'"></div>
                </div>

                <!-- Botón Leer más / Leer menos -->
                <div class="mt-6 flex justify-center border-t border-gray-100 pt-4">
                    <button @click="expanded = !expanded" class="flex items-center gap-1.5 text-blue-600 hover:text-blue-700 font-bold text-sm transition-colors focus:outline-none">
                        <span x-text="expanded ? 'Leer menos' : 'Leer más'">Leer más</span>
                        <svg class="w-4 h-4 transition-transform duration-300" :class="expanded ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>
                </div>
            @else
                <div class="prose prose-sm max-w-none text-gray-600 leading-relaxed">
                    {!! $product->description !!}
                </div>
            @endif
        </div>
    </div>

    <!-- Reseñas -->
    <div class="mt-8 bg-white rounded-2xl border border-gray-200 p-6 shadow-sm">
        <h2 class="text-2xl font-bold text-gray-900 mb-6">Reseñas de Clientes</h2>
        
        <div class="flex flex-col md:flex-row gap-10">
            <!-- Columna Izquierda: Estadísticas y Formulario -->
            <div class="w-full md:w-1/3 shrink-0">
                <div class="text-center md:text-left mb-6">
                    <div class="text-5xl font-black text-gray-900 mb-2">{{ number_format($product->average_rating ?? 5.0, 1) }}</div>
                    <div class="flex text-yellow-400 justify-center md:justify-start mb-2">
                        @for($i = 1; $i <= 5; $i++)
                        <svg class="w-5 h-5 {{ $i <= round($product->average_rating ?? 5) ? 'fill-current' : 'text-gray-200 fill-current' }}" viewBox="0 0 20 20">
                            <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                        </svg>
                        @endfor
                    </div>
                    <div class="text-sm text-gray-500 font-medium">{{ $product->reviews->count() }} valoraciones en total</div>
                </div>

                @auth
                    @php
                        $userHasReviewed = \App\Models\Review::where('user_id', auth()->id())->where('product_id', $product->id)->exists();
                        $hasPurchased = \App\Models\Order::where('user_id', auth()->id())
                            ->whereIn('status', ['paid', 'delivered', 'completed'])
                            ->whereHas('items', function ($q) use ($product) {
                                $q->where('product_id', $product->id);
                            })->exists();
                    @endphp
                    @if($userHasReviewed)
                        <div class="bg-green-50 text-green-700 p-4 rounded-xl text-sm font-medium border border-green-100 text-center">
                            ¡Ya has publicado una reseña para este producto!
                        </div>
                    @elseif(!$hasPurchased)
                        <div class="bg-yellow-50 text-yellow-700 p-4 rounded-xl text-sm font-medium border border-yellow-200 text-center">
                            <i class="fa-solid fa-lock mb-2 text-xl block"></i>
                            Solo los clientes que han comprado este producto pueden dejar una reseña.
                        </div>
                    @else
                        <div class="bg-gray-50 p-5 rounded-xl border border-gray-100">
                            <h3 class="font-bold text-gray-900 mb-4">Escribe tu opinión</h3>
                            <form action="{{ route('customer.reviews.store', $product) }}" method="POST" enctype="multipart/form-data">
                                @csrf
                                <div class="mb-4">
                                    <label class="block text-sm font-semibold text-gray-700 mb-2">Tu calificación</label>
                                    <div class="flex gap-1" x-data="{ rating: 5, hoverRating: 0 }">
                                        <input type="hidden" name="rating" x-model="rating">
                                        @for($i = 1; $i <= 5; $i++)
                                        <button type="button" 
                                            @click="rating = {{ $i }}" 
                                            @mouseenter="hoverRating = {{ $i }}" 
                                            @mouseleave="hoverRating = 0"
                                            class="focus:outline-none text-2xl transition-colors"
                                            :class="(hoverRating >= {{ $i }} || (hoverRating == 0 && rating >= {{ $i }})) ? 'text-yellow-400' : 'text-gray-300'">
                                            ★
                                        </button>
                                        @endfor
                                    </div>
                                    @error('rating') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                                </div>
                                <div class="mb-4">
                                    <label class="block text-sm font-semibold text-gray-700 mb-2">Tu comentario</label>
                                    <textarea name="comment" rows="3" class="w-full bg-white border border-gray-200 rounded-lg p-3 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500" placeholder="¿Qué te pareció este producto?..." required minlength="10"></textarea>
                                    @error('comment') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                                </div>
                                <div class="mb-6">
                                    <label class="block text-sm font-semibold text-gray-700 mb-2">Adjuntar imagen (Opcional)</label>
                                    <input type="file" name="image" accept="image/*" class="w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                                    @error('image') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                                </div>
                                <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-2.5 px-4 rounded-lg transition-colors text-sm">Publicar Reseña</button>
                            </form>
                        </div>
                    @endif
                @else
                    <div class="bg-blue-50 p-5 rounded-xl border border-blue-100 text-center">
                        <h3 class="font-bold text-gray-900 mb-2">¿Ya lo probaste?</h3>
                        <p class="text-sm text-gray-600 mb-4">Inicia sesión para compartir tu experiencia con otros usuarios.</p>
                        <a href="{{ route('login') }}" class="inline-block bg-white border border-gray-200 text-gray-800 hover:bg-gray-50 font-bold py-2 px-6 rounded-lg transition-colors text-sm">Iniciar Sesión</a>
                    </div>
                @endauth
            </div>
            
            <!-- Columna Derecha: Lista de Reseñas -->
            <div class="flex-1 w-full space-y-6">
                @php
                    $approvedReviews = $product->reviews;
                @endphp

                @forelse($approvedReviews as $review)
                <div class="border-b border-gray-100 pb-6 last:border-0 last:pb-0">
                    <div class="flex items-start justify-between mb-2">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 bg-blue-100 text-blue-600 font-bold flex items-center justify-center rounded-full uppercase">
                                {{ substr($review->user->name, 0, 2) }}
                            </div>
                            <div>
                                <div class="font-bold text-gray-900 text-sm flex items-center gap-2">
                                    {{ $review->user->name }}
                                    @if($review->is_verified)
                                    <span class="bg-green-100 text-green-700 text-[10px] px-1.5 py-0.5 rounded uppercase font-black"><i class="fa-solid fa-check-circle"></i> Compra Verificada</span>
                                    @endif
                                </div>
                                <div class="text-xs text-gray-500">{{ $review->created_at->diffForHumans() }}</div>
                            </div>
                        </div>
                        <div class="flex text-yellow-400 text-sm">
                            @for($i = 1; $i <= 5; $i++)
                                <span class="{{ $i <= $review->rating ? 'text-yellow-400' : 'text-gray-200' }}">★</span>
                            @endfor
                        </div>
                    </div>
                    <p class="text-gray-700 text-sm leading-relaxed mt-3 pl-13">
                        {{ $review->comment }}
                    </p>
                    @if($review->image)
                    <div class="mt-3 pl-13">
                        <img src="{{ asset('storage/' . $review->image) }}" class="rounded-xl object-cover max-h-48 cursor-pointer hover:opacity-90 transition-opacity" onclick="window.open(this.src, '_blank')">
                    </div>
                    @endif
                </div>
                @empty
                <div class="text-center py-10 bg-gray-50 rounded-2xl border border-gray-100 border-dashed">
                    <div class="text-4xl mb-3">⭐</div>
                    <h3 class="font-bold text-gray-900 mb-1">Aún no hay reseñas</h3>
                    <p class="text-sm text-gray-500">Sé el primero en calificar este producto.</p>
                </div>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Mobile Floating Add to Cart Bar -->
    <div class="product-detail__mobile-bar lg:hidden fixed bottom-0 left-0 right-0 bg-white/90 backdrop-blur-md border-t border-gray-200/80 shadow-[0_-8px_30px_rgba(0,0,0,0.08)] p-4 pb-[calc(1rem+env(safe-area-inset-bottom,0px))] z-50">
        <div class="flex items-center justify-between gap-4 max-w-7xl mx-auto">
            <div class="shrink-0">
                <div class="text-[10px] text-gray-500 font-bold uppercase tracking-wider mb-0.5">Precio</div>
                <div class="text-xl font-black text-blue-600 leading-none">{{ currency_format($product->discounted_price) }}</div>
            </div>
            
            @if($product->stock > 0)
            <button onclick="addToCart(this, {{ $product->id }})" class="flex-1 bg-blue-600 hover:bg-blue-700 text-white font-bold text-[15px] py-3.5 px-4 rounded-xl transition-all shadow-lg shadow-blue-600/20 flex items-center justify-center gap-2 active:scale-[0.98]">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                Añadir al carrito
            </button>
            @else
            <div class="flex-1 bg-red-50 text-red-600 py-3.5 px-4 rounded-xl text-sm font-bold text-center border border-red-100">
                <i class="fa-solid fa-triangle-exclamation mr-1"></i> Agotado
            </div>
            @endif
        </div>
    </div>

</div>

@push('scripts')
<script>
function changeProductQuantity(delta) {
    const input = document.getElementById('product-quantity');
    const current = Number.parseInt(input.value, 10) || 1;
    input.value = Math.min(Number(input.max), Math.max(1, current + delta));
}

function addToCart(btn, productId, buyNow = false) {
    const input = document.getElementById('product-quantity');
    const quantity = Number(input?.value || 1);
    const status = document.getElementById('product-cart-status');
    if (!Number.isInteger(quantity) || quantity < 1 || (input && quantity > Number(input.max))) {
        status.textContent = 'Selecciona una cantidad válida dentro del stock disponible.';
        input?.focus();
        return;
    }
    status.textContent = '';
    const originalText = btn.innerHTML;
    btn.innerHTML = '<svg class="w-5 h-5 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg> Añadiendo...';
    btn.disabled = true;

    fetch('{{ route("cart.add") }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({ product_id: productId, quantity })
    })
    .then(async res => { const data = await res.json(); if (!res.ok) throw new Error(data.message || 'No se pudo añadir el producto'); return data; })
    .then(data => {
        if (!data.success) throw new Error('No se pudo añadir el producto');
        if (data.success) {
            // Check if Livewire is defined, if not dispatch standard event
            if (typeof Livewire !== 'undefined') {
                Livewire.dispatch('cartUpdated');
            }
            window.dispatchEvent(new CustomEvent('cart-updated', { detail: { count: data.count } }));
            if (buyNow) { window.location.href = '{{ route("checkout.index") }}'; return; }
            
            btn.innerHTML = '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg> ¡Añadido!';
            btn.classList.add('bg-green-600', 'hover:bg-green-700');
            btn.classList.remove('bg-blue-600', 'hover:bg-blue-700');
            
            setTimeout(() => {
                btn.innerHTML = originalText;
                btn.classList.remove('bg-green-600', 'hover:bg-green-700');
                btn.classList.add('bg-blue-600', 'hover:bg-blue-700');
                btn.disabled = false;
                // Optional: redirect to cart
                // window.location.href = '{{ route("cart.index") }}';
            }, 2000);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        btn.innerHTML = originalText;
        btn.disabled = false;
        status.textContent = error.message || 'No se pudo añadir al carrito. Inténtalo de nuevo.';
    });
}

function addBundleToCart(btn, prod1, prod2) {
    const originalText = btn.innerHTML;
    document.getElementById('bundle-cart-status').textContent = '';
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Añadiendo...';
    btn.disabled = true;

    fetch('{{ route("cart.addBundle") }}', {
        method: 'POST',
        headers: { 
            'Content-Type': 'application/json', 
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 
            'Accept': 'application/json', 
            'X-Requested-With': 'XMLHttpRequest' 
        },
        body: JSON.stringify({ product_id_1: prod1, product_id_2: prod2 })
    })
    .then(async res => { const data = await res.json(); if (!res.ok) throw new Error(data.message || 'No se pudo añadir el paquete'); return data; })
    .then(data => {
        if (!data.success) throw new Error('No se pudo añadir el paquete');
        if (typeof Livewire !== 'undefined') Livewire.dispatch('cartUpdated');
        window.dispatchEvent(new CustomEvent('cart-updated', { detail: { count: data.count } }));
        
        btn.innerHTML = '<i class="fa-solid fa-check"></i> ¡Paquete Añadido!';
        btn.classList.add('bg-green-600', 'hover:bg-green-700');
        btn.classList.remove('bg-blue-600', 'hover:bg-blue-700');
        
        setTimeout(() => {
            btn.innerHTML = originalText;
            btn.classList.remove('bg-green-600', 'hover:bg-green-700');
            btn.classList.add('bg-blue-600', 'hover:bg-blue-700');
            btn.disabled = false;
        }, 2000);
    }).catch(error => {
        console.error(error);
        btn.innerHTML = originalText;
        btn.disabled = false;
        document.getElementById('bundle-cart-status').textContent = error.message || 'No se pudo añadir el paquete. Inténtalo de nuevo.';
    });
}

function scrollToRequirements() {
    let target = document.getElementById('requisitos-sistema') || document.getElementById('requisitos');
    
    if (!target) {
        const proseElements = document.querySelectorAll('.prose h2, .prose h3, .prose h4, .prose strong, .prose p');
        for (let el of proseElements) {
            if (el.textContent.toLowerCase().includes('requisitos')) {
                target = el;
                break;
            }
        }
    }
    
    if (!target) {
        target = document.querySelector('.prose');
    }
    
    if (target) {
        target.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
}
</script>
@endpush
@endsection
