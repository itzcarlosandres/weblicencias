@php
    $selectedIcon = $this->data['logo_icon'] ?? \App\Support\BrandIconCatalog::DEFAULT_ICON;
    $brandText = ($this->data['logo_text'] ?? '') ?: ($this->data['site_name'] ?? 'TodoKeys');
@endphp
<div class="tk-logo-picker">
    <div class="tk-logo-picker__head">
        <span class="tk-logo-picker__label">Vista previa de íconos Lucide (haz clic para elegir)</span>
        <div class="tk-logo-picker__preview">
            <span class="tk-logo-picker__preview-badge">
                {!! \App\Support\BrandIconCatalog::svg($selectedIcon, 16) !!}
            </span>
            <span class="tk-logo-picker__preview-text">{{ $brandText }}</span>
        </div>
    </div>
    <div class="tk-logo-picker__grid">
        @foreach(\App\Support\BrandIconCatalog::all() as $key => $item)
            @php $isSelected = $selectedIcon === $key; @endphp
            <button
                type="button"
                wire:click="$set('data.logo_icon', '{{ $key }}')"
                class="tk-logo-picker__item {{ $isSelected ? 'is-selected' : '' }}"
                title="{{ $item['label'] }}"
            >
                <span class="tk-logo-picker__item-icon">
                    {!! \App\Support\BrandIconCatalog::svg($key, 20) !!}
                </span>
                <span class="tk-logo-picker__item-name">{{ \Illuminate\Support\Str::before($item['label'], ' (') }}</span>
            </button>
        @endforeach
    </div>
</div>
