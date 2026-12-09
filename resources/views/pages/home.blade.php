@extends('layouts.app')
@section('content')

<!-- Forzar tema claro en el body de esta vista (G2A Clone) -->
<style>
    body { background-color: #f5f5f5 !important; color: #333 !important; }
    
    /* Sliding Grid Animation */
    @keyframes gridSlide {
        0% { background-position: 0 0; }
        100% { background-position: 40px 40px; }
    }
    .animate-grid-slide {
        animation: gridSlide 3s linear infinite;
    }
</style>

@include('pages.partials.home-hero')

<div class="max-w-[1440px] mx-auto px-4 relative z-30 mt-6 md:-mt-16">
    <section class="home-brands" aria-labelledby="home-brands-title">
        <div class="home-brands__intro">
            <div>
                <h2 id="home-brands-title">Explora por marca</h2>
                <p>Encuentra tus favoritas</p>
            </div>
            <span class="home-brands__hint" aria-hidden="true">Desliza <span>→</span></span>
        </div>
        <div class="home-brands__scroll" role="region" aria-label="Marcas disponibles" tabindex="0">
            @if(isset($brands) && $brands->count() > 0)
                @foreach($brands as $brand)
                @php
                    $brandIcon = match (\Illuminate\Support\Str::slug($brand->name)) {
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
                @endphp
                <a href="{{ route('products.index', ['brand' => $brand->slug]) }}" class="home-brands__item">
                    <span class="home-brands__mark" aria-hidden="true">
                        @if($brand->icon)
                            <i class="{{ $brand->icon }}"></i>
                        @elseif($brand->logo)
                            <img src="{{ asset('storage/' . $brand->logo) }}" alt="" loading="lazy">
                        @else
                            <i class="{{ $brandIcon }}"></i>
                        @endif
                    </span>
                    <span class="home-brands__name">{{ $brand->name }}</span>
                </a>
                @endforeach
            @else
                <p class="home-brands__empty">No hay marcas configuradas.</p>
            @endif
        </div>
    </section>
</div>

<!-- Main Content Area -->
<div class="max-w-[1440px] mx-auto px-4 py-12 flex gap-8">
    
    <!-- Center Content -->
    <div class="flex-1 min-w-0">
        
        <!-- Flash Sales Banner -->
        @php
            $hasFlashSales = \App\Models\Product::where('is_active', true)->where('is_flash_sale', true)->whereNotNull('flash_sale_end')->where('flash_sale_end', '>', now())->exists();
        @endphp
        @if($hasFlashSales)
        <a href="{{ route('products.flash-sales') }}" class="group mb-12 flex flex-col md:flex-row items-center justify-between gap-4 rounded-2xl bg-[#12141a] border border-[#2c2e36] px-6 py-5 md:px-8 shadow-sm hover:border-[#e8552e] transition-all">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-[#e8552e]/15 border border-[#e8552e]/30 text-[#ff9142] flex items-center justify-center text-xl shrink-0">
                    <i class="fa-solid fa-bolt" aria-hidden="true"></i>
                </div>
                <div>
                    <h3 class="text-white font-extrabold text-lg tracking-tight group-hover:text-[#f9af69] transition-colors" style="font-family: 'Bricolage Grotesque', sans-serif;">Ofertas Flash en curso</h3>
                    <p class="text-sm text-[#b7b5b1]">Descuentos especiales por tiempo limitado en licencias seleccionadas.</p>
                </div>
            </div>
            <span class="inline-flex items-center gap-2 shrink-0 px-5 py-2.5 rounded-full bg-[#e8552e] group-hover:bg-[#ff6b42] text-white font-bold text-xs uppercase tracking-wider transition-colors">
                Ver ofertas <i class="fa-solid fa-arrow-right text-[11px]" aria-hidden="true"></i>
            </span>
        </a>
        @endif
        
        @include('pages.partials.home-deals', ['topDeals' => $topDeals])

        <!-- Section: Últimos descubiertos -->
        <section class="mb-14" aria-labelledby="latest-products-title">
            <div class="home-section-heading">
                <div>
                    <h2 id="latest-products-title">Últimos descubiertos<span>.</span></h2>
                    <p>Licencias y productos recién incorporados al catálogo.</p>
                </div>
                <a href="{{ route('products.index') }}" class="home-section-heading__more">
                    Mostrar más <i class="fa-solid fa-arrow-right text-[11px]" aria-hidden="true"></i>
                </a>
            </div>
            <div class="home-products-grid" style="--home-grid-columns: {{ $gridColumns }};">
                @foreach($latestProducts as $product)
                <x-home-product-card :product="$product" />
                @endforeach
            </div>
        </section>

        @include('pages.partials.home-categories')

        <!-- Section: Ofertas de paquetes exclusivos -->
        <section class="mb-14" aria-labelledby="bundle-products-title">
            <div class="home-section-heading">
                <div>
                    <h2 id="bundle-products-title">Ofertas de paquetes exclusivos<span>.</span></h2>
                    <p>Ahorra más combinando licencias esenciales en un solo pedido.</p>
                </div>
                <a href="{{ route('products.index') }}" class="home-section-heading__more">
                    Mostrar más <i class="fa-solid fa-arrow-right text-[11px]" aria-hidden="true"></i>
                </a>
            </div>
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
                @foreach($bundleProducts as $product)
                <a href="{{ route('products.show', $product->slug) }}" class="bg-white rounded-2xl border border-[#dedcd3] p-4 flex gap-4 hover:-translate-y-0.5 hover:border-[#c8c4b8] hover:shadow-md transition-all group">
                    <div class="w-24 h-24 bg-[#12141a] rounded-xl flex-shrink-0 flex items-center justify-center text-[#f9af69] font-black text-2xl relative overflow-hidden">
                        @if($product->image)
                            <img src="{{ asset('storage/' . $product->image) }}" alt="{{ $product->name }}" class="w-full h-full object-cover" loading="lazy">
                        @else
                            <i class="fa-solid fa-cubes" aria-hidden="true"></i>
                        @endif
                    </div>
                    <div class="flex-1 flex flex-col justify-center min-w-0">
                        <span class="text-[10px] font-extrabold text-[#b83b1c] mb-1 uppercase tracking-wider bg-[#fbe9e5] inline-block px-2 py-0.5 rounded-full w-fit">Paquete</span>
                        <h3 class="text-sm font-extrabold text-[#12141a] line-clamp-2 mb-2 group-hover:text-[#e8552e] transition-colors">{{ $product->name }}</h3>
                        <div class="flex items-center gap-2">
                            @if($product->has_discount && $product->effective_discount > 0)
                            <span class="bg-[#d8f5df] text-[#267347] text-[10px] font-extrabold px-2 py-0.5 rounded-full">-{{ round($product->effective_discount) }}%</span>
                            @endif
                            <div class="text-lg font-extrabold text-[#12141a]" style="font-family: 'Bricolage Grotesque', sans-serif;">{{ currency_format($product->discounted_price) }}</div>
                        </div>
                    </div>
                </a>
                @endforeach
            </div>
        </section>

        <!-- Section: Los más vendidos -->
        <section id="mas-vendidos" class="mb-14" aria-labelledby="bestsellers-title">
            <div class="home-section-heading">
                <div>
                    <h2 id="bestsellers-title">Los más vendidos<span>.</span></h2>
                    <p>Las licencias favoritas de nuestra comunidad este mes.</p>
                </div>
                <a href="{{ route('products.index', ['sort' => 'best_selling']) }}" class="home-section-heading__more">
                    Mostrar más <i class="fa-solid fa-arrow-right text-[11px]" aria-hidden="true"></i>
                </a>
            </div>
            <div class="home-bestsellers-grid">
                @foreach($bestsellerProducts as $product)
                @php
                    $prevPrice = $product->compare_price > $product->discounted_price
                        ? $product->compare_price
                        : ($product->price > $product->discounted_price ? $product->price : null);
                    $disc = $prevPrice ? round((1 - $product->discounted_price / $prevPrice) * 100) : 0;
                @endphp
                <article class="home-bestseller-card {{ $loop->first ? 'home-bestseller-card--top' : '' }}">
                    <a href="{{ route('products.show', $product->slug) }}" class="home-bestseller-card__media" aria-label="Ver {{ $product->name }}">
                        @if($product->image)
                            <img src="{{ asset('storage/' . $product->image) }}" alt="{{ $product->name }}" loading="lazy">
                        @else
                            <span class="home-bestseller-card__pack" aria-hidden="true">
                                <i class="fa-solid fa-key"></i>
                                <span>{{ $product->category?->name ?? 'Licencia' }}</span>
                            </span>
                        @endif
                        <span class="home-bestseller-card__rank">#{{ $loop->iteration }}</span>
                    </a>
                    <div class="home-bestseller-card__body">
                        <div>
                            <div class="home-bestseller-card__meta">
                                <span class="home-bestseller-card__cat">{{ $product->category?->name ?? 'Licencia digital' }}</span>
                                @if($disc > 0)
                                    <span class="home-bestseller-card__discount">−{{ $disc }}%</span>
                                @endif
                            </div>
                            <a href="{{ route('products.show', $product->slug) }}" class="home-bestseller-card__title">{{ $product->name }}</a>
                        </div>
                        <div class="home-bestseller-card__footer">
                            <div class="home-bestseller-card__prices">
                                <strong>{{ currency_format($product->discounted_price) }}</strong>
                                @if($prevPrice)
                                    <del>{{ currency_format($prevPrice) }}</del>
                                @endif
                            </div>
                            <form method="POST" action="{{ route('cart.add') }}">
                                @csrf
                                <input type="hidden" name="product_id" value="{{ $product->id }}">
                                <input type="hidden" name="quantity" value="1">
                                <button type="submit" class="home-bestseller-card__btn" onclick="addCardToCart(event, {{ $product->id }}, this)">
                                    <i class="fa-solid fa-cart-shopping text-[11px]" aria-hidden="true"></i> Añadir
                                </button>
                            </form>
                        </div>
                    </div>
                </article>
                @endforeach
            </div>
        </section>

    </div>



</div>




<!-- FAQ Section -->
<div class="bg-white py-20 border-t border-[#dedcd3]">
    <div class="max-w-4xl mx-auto px-4">
        <div class="home-section-heading">
            <div>
                <h2>Preguntas frecuentes<span>.</span></h2>
                <p>Respuestas rápidas sobre licencias, entregas y soporte.</p>
            </div>
        </div>
        <div class="space-y-4">
            @php
                $faqsJson = \App\Models\Setting::get('faq_content', '[]');
                $faqs = json_decode($faqsJson, true);
                if (!is_array($faqs) || empty($faqs)) {
                    $faqs = [
                        [
                            'question' => '¿Qué es TodoKeys y por qué lo necesito?',
                            'answer' => 'TodoKeys es el marketplace líder en licencias de software y videojuegos digitales. Ofrecemos los mejores precios del mercado conectando vendedores verificados con compradores en todo el mundo.'
                        ],
                        [
                            'question' => '¿Es seguro comprar claves de software aquí?',
                            'answer' => 'Totalmente seguro. Todas nuestras transacciones están encriptadas y garantizamos que las claves provienen de fuentes legítimas. Además, contamos con una garantía de reembolso en caso de que la clave no funcione.'
                        ],
                        [
                            'question' => '¿Cómo activo mi clave de producto tras la compra?',
                            'answer' => 'Recibirás las instrucciones detalladas de activación junto con la clave en tu correo electrónico de confirmación, inmediatamente después de la compra. También puedes consultarlas en tu panel de usuario.'
                        ],
                        [
                            'question' => '¿Qué pasa si mi clave no funciona?',
                            'answer' => 'Nuestro soporte está disponible 24/7. Si una clave resulta ser defectuosa, te la reemplazaremos inmediatamente o procesaremos un reembolso.'
                        ],
                        [
                            'question' => '¿Se aplican impuestos adicionales al precio final?',
                            'answer' => 'No, todos los precios mostrados en el catálogo incluyen impuestos, por lo que el precio que ves es el precio final que pagarás.'
                        ]
                    ];
                }
            @endphp
            @foreach($faqs as $item)
            <details class="group bg-gray-50 hover:bg-gray-100 border border-gray-200 rounded-xl cursor-pointer transition-colors">
                <summary class="flex justify-between items-center font-bold p-5 text-gray-800 list-none text-sm">
                    <span>{{ $item['question'] }}</span>
                    <span class="transition-transform duration-300 group-open:rotate-180 text-[#e8552e]">
                        <svg fill="none" height="24" shape-rendering="geometricPrecision" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24" width="24"><path d="M6 9l6 6 6-6"></path></svg>
                    </span>
                </summary>
                <div class="p-5 pt-0 text-sm text-gray-600 leading-relaxed border-t border-gray-200 mt-2">
                    {{ $item['answer'] }}
                </div>
            </details>
            @endforeach
        </div>
    </div>
</div>

@endsection
