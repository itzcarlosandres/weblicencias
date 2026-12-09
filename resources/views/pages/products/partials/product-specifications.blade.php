@php
    $productType = match ($product->type) {
        'license' => 'Licencia',
        'software' => 'Software',
        'giftcard' => 'Tarjeta de regalo',
        'subscription' => 'Suscripción',
        default => 'No especificado',
    };
    $platforms = collect(preg_split('/\s*[,\/]\s*/u', trim($product->platform ?? ''), -1, PREG_SPLIT_NO_EMPTY));
    $platformIcons = \App\Models\ProductAttribute::query()->where('type', 'platform')->whereIn('value', $platforms->all())->pluck('icon', 'value');
    $configuredRegion = filled($product->region) ? \App\Models\ProductAttribute::query()->where('type', 'region')->where('value', $product->region)->first() : null;
    $allowedCountries = $configuredRegion?->countries;
    $countriesConfigured = is_array($allowedCountries);
    $countryCount = $countriesConfigured ? count($allowedCountries) : null;
    $isGlobalRegion = $countriesConfigured && $countryCount === count(\App\Support\CountryCatalog::codes());
    $countryNames = \App\Support\CountryCatalog::options();
    $previewCountries = collect($allowedCountries ?? [])->filter(fn ($code) => isset($countryNames[$code]))->take(8);
@endphp

<section class="product-specs" aria-label="Características del producto">
    <dl class="product-specs__grid">
        <div class="product-specs__item">
            <span class="product-specs__icon" aria-hidden="true"><i class="fa-solid fa-certificate"></i></span>
            <div><dt>Tipo de producto</dt><dd>{{ $productType }}</dd></div>
        </div>
        <div class="product-specs__item">
            <span class="product-specs__icon" aria-hidden="true"><i class="fa-regular fa-clock"></i></span>
            <div><dt>Entrega</dt><dd>{{ $product->delivery_time ?: 'No especificada' }}</dd></div>
        </div>
        <div class="product-specs__item">
            <span class="product-specs__icon" aria-hidden="true"><i class="fa-regular fa-circle-check"></i></span>
            <div><dt>Activación</dt><dd>{{ $product->activation_method ?: 'No especificada' }}</dd></div>
        </div>
        <div class="product-specs__item product-specs__item--platform">
            <span class="product-specs__icon" aria-hidden="true"><i class="fa-solid fa-desktop"></i></span>
            <div>
                <dt>Compatible con</dt>
                <dd class="product-specs__platforms">
                    @forelse($platforms as $platform)
                        @php
                            $configuredIcon = $platformIcons->get($platform);
                            $icon = $configuredIcon && preg_match('/\Afa-(?:brands|solid|regular) fa-[a-z0-9-]+\z/', $configuredIcon) ? $configuredIcon : match (strtolower($platform)) {
                                'windows' => 'fa-brands fa-windows',
                                'mac', 'macos', 'apple', 'ios' => 'fa-brands fa-apple',
                                'android' => 'fa-brands fa-android',
                                'steam' => 'fa-brands fa-steam',
                                'xbox' => 'fa-brands fa-xbox',
                                'playstation', 'ps4', 'ps5' => 'fa-brands fa-playstation',
                                'linux' => 'fa-brands fa-linux',
                                'pc', 'multiplataforma', 'multi' => 'fa-solid fa-desktop',
                                default => 'fa-solid fa-desktop',
                            };
                        @endphp
                        <span class="product-specs__platform">@if($icon)<i class="{{ $icon }}" aria-hidden="true"></i>@endif {{ $platform }}</span>
                    @empty
                        <span class="product-specs__unspecified">No especificada</span>
                    @endforelse
                </dd>
            </div>
        </div>
    </dl>
    <div class="product-specs__region">
        <span class="product-specs__region-icon" aria-hidden="true"><i class="fa-solid fa-globe"></i></span>
        <p>@if($isGlobalRegion)<strong>{{ $product->type === 'license' ? 'Licencia global' : 'Región global' }}</strong><span> · {{ $countryCount }} países</span>@else<strong>Región de activación</strong><span> · {{ $product->region ?: 'No especificada' }}@if($countriesConfigured) · {{ $countryCount }} países @else · Por confirmar @endif</span>@endif</p>
        <button type="button" class="product-specs__requirements" data-country-open>Comprobar mi país</button>
        @if($previewCountries->isNotEmpty())
            <div class="product-specs__flags" aria-label="Países habilitados">
                @foreach($previewCountries as $code)
                    <span class="product-specs__flag" title="{{ $countryNames[$code] }}">
                        <img src="https://flagcdn.com/24x18/{{ strtolower($code) }}.png" width="24" height="18" alt="{{ $countryNames[$code] }}" referrerpolicy="no-referrer" onerror="this.hidden=true; this.nextElementSibling.hidden=false">
                        <span class="product-specs__flag-fallback" hidden>{{ $code }}</span>
                    </span>
                @endforeach
                @if($countryCount > $previewCountries->count())
                    <span class="product-specs__flag-more">+{{ $countryCount - $previewCountries->count() }} más</span>
                @endif
            </div>
        @endif
    </div>
    <p class="product-specs__note">Este producto se entregará de forma digital. No recibirás ningún artículo físico.</p>
</section>

<dialog class="country-dialog" aria-labelledby="country-dialog-title" aria-describedby="country-dialog-description" data-country-dialog data-configured="{{ $countriesConfigured ? 'true' : 'false' }}" data-allowed="{{ json_encode($allowedCountries ?? []) }}" data-codes="{{ json_encode(\App\Support\CountryCatalog::codes()) }}">
    <div class="country-dialog__header">
        <button type="button" class="country-dialog__close" aria-label="Cerrar" data-country-close>×</button>
        <p class="country-dialog__eyebrow">Comprobación de región</p>
        <h2 id="country-dialog-title">¿Dónde se activa este producto?</h2>
        <p id="country-dialog-description"><strong>{{ $product->name }}</strong> — región: {{ $product->region ?: 'no especificada' }}. @if($countriesConfigured)Busca tu país para comprobar si está habilitado.@else La disponibilidad por país requiere confirmación.@endif</p>
        <label class="country-dialog__search">
            <span class="sr-only">Buscar un país</span>
            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
            <input type="search" placeholder="Buscar un país" autocomplete="off" data-country-search>
            <span class="country-dialog__count" aria-live="polite" data-country-count></span>
        </label>
    </div>
    <div class="country-dialog__body"><ul class="country-dialog__list" data-country-list></ul><p class="country-dialog__empty" data-country-empty hidden>No encontramos ese país. Revisa el nombre o consulta con soporte.</p></div>
    <div class="country-dialog__footer"><span>Información según la región configurada del producto.</span><a href="{{ route('contact') }}">¿Tienes dudas? Escríbenos <span aria-hidden="true">→</span></a></div>
</dialog>

@push('scripts')
<script>
(() => {
    const dialog = document.querySelector('[data-country-dialog]');
    const open = document.querySelector('[data-country-open]');
    const input = dialog.querySelector('[data-country-search]');
    const list = dialog.querySelector('[data-country-list]');
    const count = dialog.querySelector('[data-country-count]');
    const empty = dialog.querySelector('[data-country-empty]');
    const configured = dialog.dataset.configured === 'true';
    const allowed = new Set(JSON.parse(dialog.dataset.allowed));
    const codes = JSON.parse(dialog.dataset.codes);
    const names = new Intl.DisplayNames(['es'], { type: 'region' });
    const normalize = value => value.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLocaleLowerCase('es').trim();
    const countries = codes.map(code => ({code, name: names.of(code)})).sort((a, b) => {
        const availabilityOrder = configured ? Number(allowed.has(b.code)) - Number(allowed.has(a.code)) : 0;
        return availabilityOrder || a.name.localeCompare(b.name, 'es');
    });
    function render() {
        const query = normalize(input.value);
        const matches = countries.filter(country => normalize(country.name).includes(query) || country.code.toLowerCase() === query);
        const items = matches.map(country => {
            const item = document.createElement('li');
            const code = document.createElement('span');
            const flag = document.createElement('img');
            const name = document.createElement('span');
            const status = document.createElement('span');
            item.className = 'country-dialog__item';
            if (configured && allowed.has(country.code)) item.classList.add('country-dialog__item--available');
            code.className = 'country-dialog__code'; code.textContent = country.code;
            flag.className = 'country-dialog__flag'; flag.alt = ''; flag.width = 24; flag.height = 18;
            flag.loading = 'lazy'; flag.referrerPolicy = 'no-referrer';
            flag.addEventListener('load', () => { code.hidden = true; });
            flag.addEventListener('error', () => { flag.hidden = true; });
            flag.src = `https://flagcdn.com/24x18/${country.code.toLowerCase()}.png`;
            name.className = 'country-dialog__name'; name.textContent = country.name;
            status.className = 'country-dialog__status';
            status.textContent = !configured ? 'Consultar' : (allowed.has(country.code) ? 'Disponible' : 'No disponible');
            if (configured) {
                const icon = document.createElement('span');
                icon.className = 'country-dialog__status-icon';
                icon.setAttribute('aria-hidden', 'true');
                const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
                svg.setAttribute('viewBox', '0 0 16 16');
                svg.setAttribute('fill', 'none');
                const path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
                path.setAttribute('d', allowed.has(country.code) ? 'M3.25 8.1 6.4 11.1 12.75 4.85' : 'M4.5 4.5 11.5 11.5 M11.5 4.5 4.5 11.5');
                path.setAttribute('stroke', 'currentColor');
                path.setAttribute('stroke-width', '1.8');
                path.setAttribute('stroke-linecap', 'round');
                path.setAttribute('stroke-linejoin', 'round');
                svg.append(path);
                icon.append(svg);
                status.prepend(icon);
            }
            if (!configured || !allowed.has(country.code)) status.classList.add('country-dialog__status--unavailable');
            item.append(flag, code, name, status);
            return item;
        });
        const elements = [];
        const availableCount = configured ? matches.filter(country => allowed.has(country.code)).length : 0;
        if (availableCount > 0) {
            const heading = document.createElement('li');
            heading.className = 'country-dialog__group-title';
            heading.textContent = 'Países disponibles en esta región';
            elements.push(heading, ...items.slice(0, availableCount));
        }
        if (configured && availableCount > 0 && availableCount < matches.length) {
            const heading = document.createElement('li');
            heading.className = 'country-dialog__group-title country-dialog__group-title--other';
            heading.textContent = 'Otros países';
            elements.push(heading);
        }
        elements.push(...items.slice(availableCount));
        list.replaceChildren(...elements);
        count.textContent = `${matches.length} ${matches.length === 1 ? 'resultado' : 'resultados'}`;
        empty.hidden = matches.length !== 0;
    }
    open.addEventListener('click', () => { input.value = ''; render(); dialog.showModal(); input.focus(); });
    input.addEventListener('input', render);
    dialog.querySelector('[data-country-close]').addEventListener('click', () => dialog.close());
    dialog.addEventListener('close', () => open.focus());
})();
</script>
@endpush
