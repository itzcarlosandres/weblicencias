@if($topDeals->isNotEmpty())
<section id="deals" class="home-deals" aria-labelledby="home-deals-title"
    x-data="{ paused: false, touching: false, focused: false, visible: false, timer: null, observer: null, dragStart: null, dragScroll: 0, dragging: false, suppressClick: false,
        init() {
            if (this.$refs.dealsTrack.children.length < 2) return;
            this.observer = new IntersectionObserver(entries => { this.visible = entries[0].isIntersecting }, { threshold: .25 });
            this.observer.observe(this.$el);
            this.timer = setInterval(() => {
                const track = this.$refs.dealsTrack;
                if (!this.visible || this.paused || this.touching || this.focused || this.dragStart !== null || document.hidden || matchMedia('(prefers-reduced-motion: reduce)').matches) return;
                const slides = [...track.children];
                const atEnd = track.scrollLeft >= track.scrollWidth - track.clientWidth - 2;
                const next = slides.find(slide => slide.offsetLeft > track.scrollLeft + 8);
                track.scrollTo({ left: atEnd ? 0 : (next?.offsetLeft ?? 0), behavior: 'smooth' });
            }, 5500);
        },
        startDrag(event) {
            if (event.pointerType !== 'mouse' || event.button !== 0 || this.$refs.dealsTrack.scrollWidth <= this.$refs.dealsTrack.clientWidth) return;
            this.dragStart = event.clientX; this.dragScroll = this.$refs.dealsTrack.scrollLeft; this.dragging = false; this.suppressClick = false;
        },
        moveDrag(event) {
            if (this.dragStart === null) return;
            const distance = event.clientX - this.dragStart;
            if (!this.dragging && Math.abs(distance) < 6) return;
            this.dragging = true; this.suppressClick = true;
            event.preventDefault(); this.$refs.dealsTrack.scrollLeft = this.dragScroll - distance;
        },
        endDrag() { if (this.dragStart === null) return; this.dragStart = null; this.dragging = false; setTimeout(() => { this.suppressClick = false }, 0) },
        destroy() { clearInterval(this.timer); this.observer?.disconnect() }
    }" @focusin="focused = true" @focusout="focused = $el.contains($event.relatedTarget)" @touchstart.passive="touching = true" @touchend.passive="touching = false" @touchcancel.passive="touching = false">
    <div class="home-deals__heading">
        <div><p class="home-deals__intro">Selección TodoKeys</p><h2 id="home-deals-title">Top ofertas<span>.</span></h2><p class="home-deals__subtitle">Encuentra tu próxima licencia a un gran precio.</p></div>
        @if($topDeals->count() > 1)
        <button type="button" class="home-deals__pause" @click="paused = !paused" :aria-pressed="paused.toString()" x-text="paused ? 'Reanudar' : 'Pausar'" aria-label="Pausar o reanudar el desplazamiento automático">Pausar</button>
        @endif
    </div>
    <div class="home-deals__track {{ $topDeals->count() === 1 ? 'home-deals__track--single' : '' }}" x-ref="dealsTrack" tabindex="0" role="region" aria-label="Ofertas destacadas; usa las flechas del teclado o arrastra para explorar" :class="{ 'is-dragging': dragging }" @pointerdown="startDrag($event)" @pointermove.window="moveDrag($event)" @pointerup.window="endDrag()" @pointercancel.window="endDrag()" @dragstart.prevent @click.capture="if (suppressClick) { $event.preventDefault(); $event.stopPropagation(); suppressClick = false }">
        @foreach($topDeals as $deal)
            @php
                $currentPrice = (float) $deal->discounted_price;
                $originalPrice = max((float) $deal->price, (float) ($deal->compare_price ?? 0));
                $dealPercent = $originalPrice > $currentPrice && $originalPrice > 0 ? (int) round((1 - $currentPrice / $originalPrice) * 100) : 0;
            @endphp
            <article class="home-deals__slide">
                <a href="{{ route('products.show', $deal->slug) }}" class="home-deals__card" aria-label="Ver {{ $deal->name }}">
                    <div class="home-deals__content">
                        <span class="home-deals__tag">{{ $dealPercent > 0 ? 'Ahorra '.$dealPercent.'%' : 'Oferta destacada' }}</span>
                        @if($deal->category)<span class="home-deals__category">{{ $deal->category->name }}</span>@endif
                        <h3>{{ $deal->name }}</h3>
                        <div class="home-deals__prices"><strong>{{ currency_format($currentPrice) }}</strong>@if($dealPercent > 0)<del>{{ currency_format($originalPrice) }}</del>@endif</div>
                        <span class="home-deals__link">Ver producto <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></span>
                    </div>
                    <div class="home-deals__visual" aria-hidden="true"><div class="home-deals__image">@if($deal->image)<img src="{{ asset('storage/' . $deal->image) }}" alt="" loading="lazy">@else<i class="fa-solid fa-box-open"></i>@endif</div></div>
                </a>
            </article>
        @endforeach
    </div>
</section>
@endif
