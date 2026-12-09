@extends('layouts.app')

@section('title', 'Blog y Tutoriales | TodoKeys')
@section('description', 'Descubre las mejores guías, tutoriales y noticias sobre software y licencias digitales.')

@php
    $resolvePostIcon = function ($post): string {
        $hint = strtolower($post->title);
        return match (true) {
            str_contains($hint, 'windows') => 'fa-brands fa-windows',
            str_contains($hint, 'office') || str_contains($hint, '365') => 'fa-solid fa-file-lines',
            str_contains($hint, 'antivirus') || str_contains($hint, 'seguridad') => 'fa-solid fa-shield-halved',
            str_contains($hint, 'oferta') || str_contains($hint, 'descuento') => 'fa-solid fa-tags',
            str_contains($hint, 'juego') || str_contains($hint, 'steam') || str_contains($hint, 'xbox') => 'fa-solid fa-gamepad',
            default => 'fa-solid fa-key',
        };
    };

    $readingMinutes = function ($post): int {
        $words = str_word_count(strip_tags((string) $post->content));
        return max(1, (int) ceil($words / 200));
    };

    $showLead = $posts->onFirstPage() && $posts->count() > 1;
    $leadPost = $showLead ? $posts->first() : null;
    $gridPosts = $showLead ? $posts->slice(1) : $posts;
@endphp

@section('content')
<div class="blog-index">
    <div class="blog-index__container">
        <header class="blog-index__header">
            <div>
                <h1 class="blog-index__title">Blog y tutoriales<span>.</span></h1>
                <p class="blog-index__subtitle">Guías prácticas, activación paso a paso y novedades sobre licencias digitales.</p>
            </div>
            @if($posts->total() > 0)
            <div class="blog-index__count">
                <i class="fa-solid fa-book-open" aria-hidden="true"></i>
                <span>{{ $posts->total() }} {{ $posts->total() === 1 ? 'artículo' : 'artículos' }}</span>
            </div>
            @endif
        </header>

        @if($posts->isEmpty())
            <div class="blog-empty">
                <div class="blog-empty__icon" aria-hidden="true">
                    <i class="fa-solid fa-newspaper"></i>
                </div>
                <h2 class="text-xl font-extrabold text-[#12141a] mb-2">Próximamente</h2>
                <p class="text-[#535862] text-sm">Estamos preparando guías y tutoriales para ti.</p>
            </div>
        @else
            @if($leadPost)
            <article class="blog-lead">
                <a href="{{ route('blog.show', $leadPost->slug) }}" class="blog-lead__media" aria-label="{{ $leadPost->title }}">
                    @if($leadPost->image)
                        <img src="{{ asset('storage/' . $leadPost->image) }}" alt="{{ $leadPost->title }}">
                    @else
                        <div class="blog-cover-fallback" aria-hidden="true">
                            <span class="blog-cover-fallback__icon"><i class="{{ $resolvePostIcon($leadPost) }}"></i></span>
                            <span class="blog-cover-fallback__topic">{{ $leadPost->title }}</span>
                        </div>
                    @endif
                </a>
                <div class="blog-lead__body">
                    <div class="blog-meta">
                        <span><i class="fa-regular fa-calendar" aria-hidden="true"></i> {{ $leadPost->published_at?->format('d M, Y') }}</span>
                        <span><i class="fa-regular fa-clock" aria-hidden="true"></i> {{ $readingMinutes($leadPost) }} min de lectura</span>
                        <span><i class="fa-regular fa-eye" aria-hidden="true"></i> {{ $leadPost->views_count }}</span>
                    </div>
                    <h2 class="blog-lead__title">
                        <a href="{{ route('blog.show', $leadPost->slug) }}">{{ $leadPost->title }}</a>
                    </h2>
                    <p class="blog-lead__excerpt">
                        {{ $leadPost->excerpt ?? Str::limit(strip_tags($leadPost->content), 180) }}
                    </p>
                    <div class="blog-card__footer">
                        <div class="blog-author">
                            <span class="blog-author__avatar">
                                @if($leadPost->author && $leadPost->author->avatar)
                                    <img src="{{ $leadPost->author->avatar_url }}" alt="{{ $leadPost->author->name }}">
                                @else
                                    {{ strtoupper(substr($leadPost->author->name ?? 'T', 0, 1)) }}
                                @endif
                            </span>
                            <span class="blog-author__name">{{ $leadPost->author->name ?? 'Equipo TodoKeys' }}</span>
                        </div>
                        <a href="{{ route('blog.show', $leadPost->slug) }}" class="blog-read-more">
                            Leer artículo <i class="fa-solid fa-arrow-right text-[11px]" aria-hidden="true"></i>
                        </a>
                    </div>
                </div>
            </article>
            @endif

            <div class="blog-grid">
                @foreach($gridPosts as $post)
                <article class="blog-card">
                    <a href="{{ route('blog.show', $post->slug) }}" class="blog-card__media" aria-label="{{ $post->title }}">
                        @if($post->image)
                            <img src="{{ asset('storage/' . $post->image) }}" alt="{{ $post->title }}" loading="lazy">
                        @else
                            <div class="blog-cover-fallback" aria-hidden="true">
                                <span class="blog-cover-fallback__icon"><i class="{{ $resolvePostIcon($post) }}"></i></span>
                                <span class="blog-cover-fallback__topic">{{ Str::limit($post->title, 54) }}</span>
                            </div>
                        @endif
                    </a>
                    <div class="blog-card__body">
                        <div class="blog-meta">
                            <span><i class="fa-regular fa-calendar" aria-hidden="true"></i> {{ $post->published_at?->format('d M, Y') }}</span>
                            <span><i class="fa-regular fa-clock" aria-hidden="true"></i> {{ $readingMinutes($post) }} min</span>
                            <span><i class="fa-regular fa-eye" aria-hidden="true"></i> {{ $post->views_count }}</span>
                        </div>
                        <h2 class="blog-card__title">
                            <a href="{{ route('blog.show', $post->slug) }}">{{ $post->title }}</a>
                        </h2>
                        <p class="blog-card__excerpt">
                            {{ $post->excerpt ?? Str::limit(strip_tags($post->content), 120) }}
                        </p>
                        <div class="blog-card__footer">
                            <div class="blog-author">
                                <span class="blog-author__avatar">
                                    @if($post->author && $post->author->avatar)
                                        <img src="{{ $post->author->avatar_url }}" alt="{{ $post->author->name }}">
                                    @else
                                        {{ strtoupper(substr($post->author->name ?? 'T', 0, 1)) }}
                                    @endif
                                </span>
                                <span class="blog-author__name">{{ $post->author->name ?? 'Equipo TodoKeys' }}</span>
                            </div>
                            <a href="{{ route('blog.show', $post->slug) }}" class="blog-read-more">
                                Leer <i class="fa-solid fa-arrow-right text-[11px]" aria-hidden="true"></i>
                            </a>
                        </div>
                    </div>
                </article>
                @endforeach
            </div>

            @if($posts->hasPages())
                <div class="mt-12 flex justify-center">
                    {{ $posts->links() }}
                </div>
            @endif
        @endif
    </div>
</div>
@endsection
