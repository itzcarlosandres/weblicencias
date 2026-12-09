@php
    $showcaseProducts = \App\Models\Product::query()
        ->with('category')
        ->where('is_active', true)
        ->orderByRaw('CASE WHEN image IS NOT NULL AND image != "" THEN 0 ELSE 1 END')
        ->orderByDesc('sold_count')
        ->latest()
        ->take(18)
        ->get();

    $productRows = $showcaseProducts->isNotEmpty()
        ? [
            $showcaseProducts->values(),
            $showcaseProducts->reverse()->values(),
            $showcaseProducts->shuffle()->values(),
        ]
        : [];

    $resolveTileIcon = function ($product): string {
        $name = strtolower($product->name . ' ' . ($product->category->slug ?? ''));
        return match (true) {
            str_contains($name, 'windows') => 'fa-brands fa-windows',
            str_contains($name, 'office') || str_contains($name, '365') => 'fa-solid fa-file-lines',
            str_contains($name, 'steam') => 'fa-brands fa-steam',
            str_contains($name, 'xbox') => 'fa-brands fa-xbox',
            str_contains($name, 'playstation') => 'fa-brands fa-playstation',
            str_contains($name, 'spotify') => 'fa-brands fa-spotify',
            str_contains($name, 'netflix') || str_contains($name, 'streaming') => 'fa-solid fa-tv',
            str_contains($name, 'antivirus') || str_contains($name, 'norton') || str_contains($name, 'kaspersky') || str_contains($name, 'bitdefender') => 'fa-solid fa-shield-halved',
            str_contains($name, 'gift') => 'fa-solid fa-gift',
            default => 'fa-solid fa-key',
        };
    };
@endphp

@if(!empty($productRows))
<div class="auth-login__backdrop" aria-hidden="true">
    @foreach($productRows as $rowIndex => $rowProducts)
    <div class="auth-login__marquee {{ $rowIndex % 2 === 0 ? 'auth-login__marquee--left' : 'auth-login__marquee--right' }}">
        @for($repeat = 0; $repeat < 2; $repeat++)
        <div class="auth-login__track">
            @foreach($rowProducts as $product)
            <div class="auth-login__tile {{ $product->image ? 'auth-login__tile--has-image' : '' }}">
                @if($product->image)
                    <img src="{{ asset('storage/' . $product->image) }}" alt="" loading="lazy">
                    <div class="auth-login__tile-overlay">
                        <span class="auth-login__tile-name">{{ $product->name }}</span>
                        <span class="auth-login__tile-price">{{ currency_format($product->discounted_price) }}</span>
                    </div>
                @else
                    <div class="auth-login__tile-icon">
                        <i class="{{ $resolveTileIcon($product) }}"></i>
                    </div>
                    <div>
                        <div class="auth-login__tile-name">{{ $product->name }}</div>
                        <div class="auth-login__tile-price">{{ currency_format($product->discounted_price) }}</div>
                    </div>
                @endif
            </div>
            @endforeach
        </div>
        @endfor
    </div>
    @endforeach
</div>
@endif

<div class="auth-login__vignette" aria-hidden="true"></div>
