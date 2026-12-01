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
        <a href="{{ route('products.flash-sales') }}" class="block mb-10 rounded-2xl p-1 shadow-lg shadow-blue-500/20 hover:shadow-blue-500/40 hover:-translate-y-1 transition-all group overflow-hidden relative" style="background: linear-gradient(to right, #3b82f6, #2563eb, #1d4ed8);">
            <div class="absolute inset-0 bg-[url('https://www.transparenttextures.com/patterns/carbon-fibre.png')] opacity-20"></div>
            <div class="backdrop-blur-sm rounded-xl py-4 px-6 md:px-10 flex flex-col md:flex-row items-center justify-between gap-4 relative z-10" style="background-color: rgba(10, 10, 10, 0.95);">
                <div class="flex items-center gap-4">
                    <div class="w-12 h-12 bg-blue-500/20 text-blue-400 rounded-full flex items-center justify-center text-xl shadow-inner border border-blue-500/30">
                        <i class="fa-solid fa-bolt animate-bounce" style="color: #60a5fa;"></i>
                    </div>
                    <div>
                        <h3 class="text-white font-black text-lg tracking-wide uppercase group-hover:text-blue-400 transition-colors">Ofertas Flash en Curso</h3>
                        <p class="text-sm" style="color: #9ca3af;">Descuentos extremos por tiempo limitado. ¡No te lo pierdas!</p>
                    </div>
                </div>
                <div class="flex-shrink-0 px-6 py-2 rounded-full font-black text-sm uppercase tracking-wider group-hover:scale-105 transition-all shadow-md" style="background-color: #2563eb; color: white;">
                    Ver Ofertas
                </div>
            </div>
        </a>
        @endif
        
        @include('pages.partials.home-deals', ['topDeals' => $topDeals])


        @include('pages.partials.home-categories')

        <!-- Section: Últimos descubiertos -->
        <div class="mb-14">
            <div class="flex items-center justify-between mb-5">
                <h2 class="text-xl font-bold text-gray-900">Últimos descubiertos</h2>
                <a href="{{ route('products.index') }}" class="text-xs font-bold text-blue-600 bg-blue-50 px-4 py-2 rounded-full hover:bg-blue-100 transition-colors">Mostrar más</a>
            </div>
            <div class="home-products-grid">
                @foreach($latestProducts as $product)
                <x-home-product-card :product="$product" />
                @endforeach
            </div>
        </div>

        <!-- Section: Ofertas de paquetes exclusivos -->
        <div class="mb-14">
            <div class="flex items-center justify-between mb-5">
                <h2 class="text-xl font-bold text-gray-900">Ofertas de paquetes exclusivos</h2>
                <a href="{{ route('products.index') }}" class="text-xs font-bold text-blue-600 bg-blue-50 px-4 py-2 rounded-full hover:bg-blue-100 transition-colors">Mostrar más</a>
            </div>
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
                @foreach($bundleProducts as $product)
                <a href="{{ route('products.show', $product->slug) }}" class="bg-white rounded-xl shadow-sm border border-gray-200 p-4 flex gap-4 hover:shadow-lg transition-shadow cursor-pointer group">
                    <div class="w-24 h-24 bg-gradient-to-br from-indigo-600 to-purple-600 rounded-lg flex-shrink-0 flex items-center justify-center text-white font-black text-3xl shadow-inner relative overflow-hidden">
                        @if($product->image)
                            <img src="{{ asset('storage/' . $product->image) }}" class="w-full h-full object-cover">
                        @else
                            X5
                        @endif
                        <div class="absolute inset-0 bg-white/20 transform -skew-x-12 -translate-x-full group-hover:translate-x-full transition-transform duration-700"></div>
                    </div>
                    <div class="flex-1 flex flex-col justify-center">
                        <div class="text-[10px] font-bold text-purple-600 mb-1 uppercase tracking-wider bg-purple-50 inline-block px-2 py-0.5 rounded w-fit">Paquete</div>
                        <h3 class="text-sm font-bold text-gray-900 line-clamp-2 mb-2 group-hover:text-blue-600 transition-colors">{{ $product->name }}</h3>
                        <div class="flex items-center gap-2">
                            @if($product->has_discount && $product->effective_discount > 0)
                            <span class="bg-[#f48024] text-white text-[10px] font-bold px-1.5 py-0.5 rounded shadow-sm">-{{ round($product->effective_discount) }}%</span>
                            @endif
                            <div class="text-lg font-black text-gray-900">{{ currency_format($product->discounted_price) }}</div>
                        </div>
                    </div>
                </a>
                @endforeach
            </div>
        </div>

        <!-- Section: Los más vendidos -->
        <div id="mas-vendidos" class="mb-14">
            <div class="flex items-center justify-between mb-5">
                <h2 class="text-xl font-bold text-gray-900">Los más vendidos</h2>
                <a href="{{ route('products.index', ['sort' => 'best_selling']) }}" class="text-xs font-bold text-blue-600 bg-blue-50 px-4 py-2 rounded-full hover:bg-blue-100 transition-colors">Mostrar más</a>
            </div>
            <div class="home-products-grid">
                @foreach($bestsellerProducts as $product)
                <x-home-product-card :product="$product" :badge="'#' . $loop->iteration . ' HOT'" />
                @endforeach
            </div>
        </div>

        <!-- Section: ¿Cuál es tu presupuesto? -->
        <div class="mb-14">
            <h2 class="text-xl font-bold text-gray-900 mb-5">¿Cuál es tu presupuesto?</h2>
            <div class="flex gap-4 overflow-x-auto hide-scrollbar pb-4">
                <a href="{{ route('products.index', ['max_price' => 5]) }}" class="min-w-[140px] flex-1 bg-white border-2 border-blue-500 rounded-xl px-6 py-4 text-center group hover:bg-blue-500 transition-colors shadow-sm">
                    <span class="text-blue-600 font-black text-lg group-hover:text-white transition-colors block">HASTA $5</span>
                </a>
                <a href="{{ route('products.index', ['max_price' => 10]) }}" class="min-w-[140px] flex-1 bg-white border-2 border-blue-500 rounded-xl px-6 py-4 text-center group hover:bg-blue-500 transition-colors shadow-sm">
                    <span class="text-blue-600 font-black text-lg group-hover:text-white transition-colors block">HASTA $10</span>
                </a>
                <a href="{{ route('products.index', ['max_price' => 15]) }}" class="min-w-[140px] flex-1 bg-white border-2 border-blue-500 rounded-xl px-6 py-4 text-center group hover:bg-blue-500 transition-colors shadow-sm">
                    <span class="text-blue-600 font-black text-lg group-hover:text-white transition-colors block">HASTA $15</span>
                </a>
                <a href="{{ route('products.index', ['max_price' => 20]) }}" class="min-w-[140px] flex-1 bg-white border-2 border-blue-500 rounded-xl px-6 py-4 text-center group hover:bg-blue-500 transition-colors shadow-sm">
                    <span class="text-blue-600 font-black text-lg group-hover:text-white transition-colors block">HASTA $20</span>
                </a>
                <a href="{{ route('products.index', ['min_price' => 20]) }}" class="min-w-[140px] flex-1 bg-white border-2 border-blue-500 rounded-xl px-6 py-4 text-center group hover:bg-blue-500 transition-colors shadow-sm">
                    <span class="text-blue-600 font-black text-lg group-hover:text-white transition-colors block">MÁS DE $20</span>
                </a>
            </div>
        </div>

    </div>



</div>




<!-- FAQ Section -->
<div class="bg-white py-20 border-t border-gray-200">
    <div class="max-w-4xl mx-auto px-4">
        <h2 class="text-2xl font-bold text-gray-900 mb-8">FAQ</h2>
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
                    <span class="transition-transform duration-300 group-open:rotate-180 text-blue-600">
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
