@php
    $heroProducts = $featuredProducts;
    $heroListTitle = 'Productos destacados';
    $heroSlides = $heroProducts->chunk(4)->values();
@endphp
<section class="home-hero" aria-labelledby="home-hero-title">
    <div class="home-hero__grid" aria-hidden="true"></div>
    <div class="home-hero__inner">
        <div class="home-hero__copy">
            <div class="home-hero__eyebrow"><span aria-hidden="true">✦</span> {{ App\Models\Setting::get('hero_badge', 'Licencias digitales') }}</div>
            <h1 id="home-hero-title">{{ App\Models\Setting::get('hero_title', 'Licencias de Software Genuinas.') }} <span>{{ App\Models\Setting::get('hero_subtitle', 'Entregadas al Instante.') }}</span></h1>
            <p class="home-hero__description">{{ App\Models\Setting::get('hero_description', 'Windows, Office y más: descubre licencias digitales para las herramientas que necesitas.') }}</p>
            <div class="home-hero__actions">
                <a class="home-hero__button home-hero__button--primary" href="{{ route('products.index') }}">Ver todos los productos <span aria-hidden="true">→</span></a>
                <a class="home-hero__button home-hero__button--outline" href="{{ route('products.index') }}">{{ $heroListTitle }}</a>
            </div>
            <ul class="home-hero__benefits">
                <li><span aria-hidden="true">✓</span>{{ App\Models\Setting::get('hero_feature_1', 'Entrega instantánea') }}</li>
                <li><span aria-hidden="true">✓</span>{{ App\Models\Setting::get('hero_feature_2', 'Claves originales') }}</li>
                <li><span aria-hidden="true">✓</span>{{ App\Models\Setting::get('hero_feature_3', 'Soporte garantizado') }}</li>
            </ul>
            @php
                $heroPayments = collect(['payment_paypal_enabled' => 'PayPal', 'payment_mercadopago_enabled' => 'Mercado Pago', 'payment_wompi_enabled' => 'Wompi'])->filter(fn ($name, $key) => App\Models\Setting::get($key) == '1');
            @endphp
            @if($heroPayments->isNotEmpty())
            <div class="home-hero__payments"><span>Pago seguro</span><div>@foreach($heroPayments as $payment)<span>{{ $payment }}</span>@endforeach</div></div>
            @endif
        </div>
        @if($heroProducts->isNotEmpty())
        <div class="home-hero__showcase">
            <div class="home-hero__feed"><span></span> Descubre nuestras licencias digitales</div>
            <div class="home-hero__panel" x-data="{ slide: 0, count: {{ $heroSlides->count() }}, paused: false, start() { if (this.count < 2 || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return; setInterval(() => { if (!this.paused && !document.hidden) this.slide = (this.slide + 1) % this.count }, 5000) } }" x-init="start()" @mouseenter="paused = true" @mouseleave="paused = false" @focusin="paused = true" @focusout="if (!$el.contains($event.relatedTarget)) paused = false" aria-label="Productos destacados">
                <div class="home-hero__panel-heading">
                    <div class="home-hero__panel-heading-copy"><span class="home-hero__bolt" aria-hidden="true"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 14a1 1 0 0 1-.78-1.63l9.9-10.2a.5.5 0 0 1 .86.46l-1.92 6.02A1 1 0 0 0 13 10h7a1 1 0 0 1 .78 1.63l-9.9 10.2a.5.5 0 0 1-.86-.46l1.92-6.02A1 1 0 0 0 11 14z"/></svg></span><div><strong>{{ $heroListTitle }}</strong><small>Explora nuestra selección</small></div></div>
                    <a href="{{ route('products.index') }}">Ver todo <span aria-hidden="true">→</span></a>
                </div>
                <div class="home-hero__slider">
                  @foreach($heroSlides as $slideIndex => $slideProducts)
                  <div class="home-hero__products" x-show="slide === {{ $slideIndex }}" @if($slideIndex > 0) x-cloak @endif x-transition:enter="home-hero__slide-enter" x-transition:enter-start="home-hero__slide-enter-start" x-transition:enter-end="home-hero__slide-enter-end" role="group" aria-label="Grupo {{ $slideIndex + 1 }} de {{ $heroSlides->count() }}">
                    @foreach($slideProducts as $product)
                    <a class="home-hero__product" href="{{ route('products.show', $product->slug) }}">
                        <span class="home-hero__image"><span class="home-hero__rank">{{ $slideIndex * 4 + $loop->iteration }}</span>@if($product->image)<img src="{{ asset('storage/' . $product->image) }}" alt="" loading="lazy">@else<i class="fa-solid fa-box-open" aria-hidden="true"></i>@endif</span>
                        <span class="home-hero__product-info"><strong>{{ $product->name }}</strong><small><i></i>{{ $product->delivery_time ?: 'Licencia digital' }}</small></span>
                        <span class="home-hero__price">{{ currency_format($product->discounted_price) }}@if($product->compare_price > $product->discounted_price)<del>{{ currency_format($product->compare_price) }}</del>@endif</span>
                    </a>
                    @endforeach
                  </div>
                  @endforeach
                </div>
            </div>
        </div>
        @endif
    </div>
</section>
