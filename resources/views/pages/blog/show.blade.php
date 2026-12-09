@extends('layouts.app')

@section('title', $post->meta_title ?? $post->title . ' | TodoKeys')
@section('description', $post->meta_description ?? Str::limit(strip_tags($post->content), 160))

@php
    $words = str_word_count(strip_tags((string) $post->content));
    $readingMinutes = max(1, (int) ceil($words / 200));

    $resolvePostIcon = function ($item): string {
        $hint = strtolower($item->title);
        return match (true) {
            str_contains($hint, 'windows') => 'fa-brands fa-windows',
            str_contains($hint, 'office') || str_contains($hint, '365') => 'fa-solid fa-file-lines',
            str_contains($hint, 'antivirus') || str_contains($hint, 'seguridad') => 'fa-solid fa-shield-halved',
            str_contains($hint, 'oferta') || str_contains($hint, 'descuento') => 'fa-solid fa-tags',
            str_contains($hint, 'juego') || str_contains($hint, 'steam') || str_contains($hint, 'xbox') => 'fa-solid fa-gamepad',
            default => 'fa-solid fa-key',
        };
    };
@endphp

@section('content')
<div class="blog-show">
    <header class="blog-show__hero">
        @if($post->image)
        <div class="blog-show__hero-bg" aria-hidden="true">
            <img src="{{ asset('storage/' . $post->image) }}" alt="">
        </div>
        @endif

        <div class="blog-show__hero-inner">
            <a href="{{ route('blog.index') }}" class="blog-show__back">
                <i class="fa-solid fa-arrow-left text-[11px]" aria-hidden="true"></i> Blog y tutoriales
            </a>

            <div class="blog-show__hero-meta">
                <span><i class="fa-regular fa-calendar" aria-hidden="true"></i> {{ $post->published_at?->format('d M, Y') }}</span>
                <span><i class="fa-regular fa-clock" aria-hidden="true"></i> {{ $readingMinutes }} min de lectura</span>
                <span><i class="fa-regular fa-eye" aria-hidden="true"></i> {{ $post->views_count }} vistas</span>
            </div>

            <h1 class="blog-show__title">{{ $post->title }}</h1>

            @if($post->excerpt)
                <p class="blog-show__excerpt">{{ $post->excerpt }}</p>
            @endif

            <div class="blog-show__author">
                <span class="blog-show__author-avatar">
                    @if($post->author && $post->author->avatar)
                        <img src="{{ $post->author->avatar_url }}" alt="{{ $post->author->name }}">
                    @else
                        {{ strtoupper(substr($post->author->name ?? 'T', 0, 1)) }}
                    @endif
                </span>
                <span class="blog-show__author-name">{{ $post->author->name ?? 'Equipo TodoKeys' }}</span>
            </div>
        </div>
    </header>

    <div class="blog-show__article-wrap">
        <div class="blog-show__sheet">
            <article class="blog-show__prose">
                {!! $post->content !!}
            </article>

            <div class="blog-show__cta">
                <div>
                    <h3>¿Necesitas una licencia para tu equipo?</h3>
                    <p>En TodoKeys ofrecemos licencias originales, entrega inmediata y soporte garantizado.</p>
                </div>
                <a href="{{ route('products.index') }}" class="blog-show__cta-btn">
                    Ver catálogo de software <i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
                </a>
            </div>
        </div>
    </div>

    @if($featuredProducts->isNotEmpty())
    <section class="blog-show__section" aria-labelledby="blog-recommended-title">
        <div class="blog-show__section-header">
            <div>
                <h2 id="blog-recommended-title" class="blog-show__section-title">Productos recomendados<span>.</span></h2>
                <p class="blog-show__section-sub">Licencias digitales seleccionadas con entrega inmediata.</p>
            </div>
            <a href="{{ route('products.index') }}" class="home-section-heading__more">
                Ver catálogo <i class="fa-solid fa-arrow-right text-[11px]" aria-hidden="true"></i>
            </a>
        </div>

        <div class="home-products-grid" style="--home-grid-columns: 4;">
            @foreach($featuredProducts as $product)
                <x-home-product-card :product="$product" />
            @endforeach
        </div>
    </section>
    @endif

    @if($relatedPosts->isNotEmpty())
    <section class="blog-show__section" aria-labelledby="blog-related-title">
        <div class="blog-show__section-header">
            <div>
                <h2 id="blog-related-title" class="blog-show__section-title">Artículos relacionados<span>.</span></h2>
                <p class="blog-show__section-sub">Sigue explorando nuestras guías y tutoriales.</p>
            </div>
            <a href="{{ route('blog.index') }}" class="home-section-heading__more">
                Ver todos <i class="fa-solid fa-arrow-right text-[11px]" aria-hidden="true"></i>
            </a>
        </div>

        <div class="blog-grid">
            @foreach($relatedPosts as $related)
            <article class="blog-card">
                <a href="{{ route('blog.show', $related->slug) }}" class="blog-card__media" aria-label="{{ $related->title }}">
                    @if($related->image)
                        <img src="{{ asset('storage/' . $related->image) }}" alt="{{ $related->title }}" loading="lazy">
                    @else
                        <div class="blog-cover-fallback" aria-hidden="true">
                            <span class="blog-cover-fallback__icon"><i class="{{ $resolvePostIcon($related) }}"></i></span>
                            <span class="blog-cover-fallback__topic">{{ Str::limit($related->title, 54) }}</span>
                        </div>
                    @endif
                </a>
                <div class="blog-card__body">
                    <div class="blog-meta">
                        <span><i class="fa-regular fa-calendar" aria-hidden="true"></i> {{ $related->published_at?->format('d M, Y') }}</span>
                        <span><i class="fa-regular fa-eye" aria-hidden="true"></i> {{ $related->views_count }}</span>
                    </div>
                    <h3 class="blog-card__title">
                        <a href="{{ route('blog.show', $related->slug) }}">{{ $related->title }}</a>
                    </h3>
                    <p class="blog-card__excerpt">
                        {{ $related->excerpt ?? Str::limit(strip_tags($related->content), 110) }}
                    </p>
                    <div class="blog-card__footer">
                        <span class="blog-author__name">{{ $related->author->name ?? 'Equipo TodoKeys' }}</span>
                        <a href="{{ route('blog.show', $related->slug) }}" class="blog-read-more">
                            Leer <i class="fa-solid fa-arrow-right text-[11px]" aria-hidden="true"></i>
                        </a>
                    </div>
                </div>
            </article>
            @endforeach
        </div>
    </section>
    @endif
</div>
@endsection
