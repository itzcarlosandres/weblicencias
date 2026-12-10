@php
    $siteName = \App\Models\Setting::get('site_name', 'TodoKeys');
    $siteLogo = \App\Models\Setting::get('logo');
    $activeCurrency = session('currency', 'USD');
    $menuCategoriesArray = \Illuminate\Support\Facades\Cache::rememberForever('menu_categories', function() {
        return \App\Models\Category::roots()->active()->orderBy('order')->get()->toArray();
    });
    $menuCategories = \App\Models\Category::hydrate($menuCategoriesArray);
@endphp
<nav x-data="{ mobileOpen: false, searchOpen: false }" class="store-navigation">
    @include('layouts.partials.desktop-navigation')

    <!-- Mobile Search Dropdown -->
    <div x-show="searchOpen" x-transition class="md:hidden bg-[#1a1d29] p-3 border-t border-white/10" style="display: none;">
        <form action="{{ route('products.index') }}" method="GET" class="relative flex items-center w-full h-[44px] bg-white rounded overflow-hidden shadow-inner">
            <input type="text" name="search" placeholder="Busca en TodoKeys..." class="w-full h-full text-sm text-gray-900 focus:outline-none pl-4 placeholder-gray-500 bg-transparent">
            <button type="submit" class="bg-[#e8552e] text-white h-full px-5 font-bold text-sm">
                Buscar
            </button>
        </form>
    </div>

    <!-- Mobile Sidebar Menu -->
    @php
        $mobileBrandText = \App\Models\Setting::get('logo_text') ?: $siteName;
        $mobileBrandIcon = \App\Models\Setting::get('logo_icon', \App\Support\BrandIconCatalog::DEFAULT_ICON);
        $mobileBrandMode = \App\Models\Setting::get('logo_mode') ?: ($siteLogo ? 'image' : 'icon_text');
        $resolveMobileCategoryIcon = function ($category): string {
            if ($category->icon && Str::startsWith($category->icon, 'fa-')) {
                return $category->icon;
            }

            return match ($category->slug) {
                'software' => 'fa-solid fa-laptop-code',
                'windows' => 'fa-brands fa-windows',
                'office' => 'fa-solid fa-file-lines',
                'antivirus' => 'fa-solid fa-shield-halved',
                'juegos' => 'fa-solid fa-gamepad',
                'steam' => 'fa-brands fa-steam',
                'xbox' => 'fa-brands fa-xbox',
                'playstation' => 'fa-brands fa-playstation',
                'gift-cards' => 'fa-solid fa-gift',
                'streaming' => 'fa-solid fa-tv',
                default => 'fa-solid fa-layer-group',
            };
        };
    @endphp
    <div x-show="mobileOpen" class="fixed inset-0 z-[100] xl:hidden" style="display: none;" @keydown.escape.window="mobileOpen = false">
        <!-- Backdrop -->
        <div x-show="mobileOpen" x-transition.opacity.duration.250ms class="fixed inset-0 bg-black/65 backdrop-blur-sm" @click="mobileOpen = false"></div>

        <!-- Sidebar -->
        <aside
            x-show="mobileOpen"
            x-transition:enter="transition ease-out duration-300 transform"
            x-transition:enter-start="-translate-x-full"
            x-transition:enter-end="translate-x-0"
            x-transition:leave="transition ease-in duration-200 transform"
            x-transition:leave-start="translate-x-0"
            x-transition:leave-end="-translate-x-full"
            aria-label="Menú principal móvil"
            class="tk-mobile-drawer fixed inset-y-0 left-0 w-[min(86vw,340px)] shadow-2xl flex flex-col border-r border-white/10"
        >
            <!-- Drawer Header -->
            <div class="px-5 pt-4 pb-3.5 border-b border-white/[0.08] shrink-0 space-y-3.5">
                <div class="flex items-center justify-between gap-3">
                    <a href="{{ route('home') }}" @click="mobileOpen = false" class="inline-flex items-center gap-2.5 text-white no-underline">
                        @if($siteLogo && $mobileBrandMode === 'image')
                            <img src="{{ asset('storage/settings/' . $siteLogo) }}" alt="{{ $mobileBrandText }}" class="h-7 w-auto object-contain">
                        @elseif($siteLogo && $mobileBrandMode === 'image_text')
                            <img src="{{ asset('storage/settings/' . $siteLogo) }}" alt="" class="h-7 w-auto object-contain">
                            <span class="font-['Bricolage_Grotesque',sans-serif] text-xl font-extrabold tracking-tight">{{ $mobileBrandText }}</span>
                        @else
                            <span class="grid w-8 h-8 place-items-center rounded-lg bg-[#e8552e] text-white shrink-0">{!! \App\Support\BrandIconCatalog::svg($mobileBrandIcon, 16) !!}</span>
                            <span class="font-['Bricolage_Grotesque',sans-serif] text-xl font-extrabold tracking-tight">{{ $mobileBrandText }}</span>
                        @endif
                    </a>

                    <button
                        type="button"
                        @click="mobileOpen = false"
                        aria-label="Cerrar menú"
                        class="grid w-9 h-9 place-items-center rounded-xl bg-white/[0.06] border border-white/10 text-[#d6d9e0] hover:text-white hover:bg-white/10 focus-visible:outline-2 focus-visible:outline-[#e8552e] transition-colors"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <form action="{{ route('products.index') }}" method="GET" role="search" class="flex items-center h-10 rounded-xl bg-[#181b23] border border-white/[0.09] focus-within:border-[#e8552e]/60 px-3 gap-2.5 transition-colors">
                    <i class="fa-solid fa-magnifying-glass text-xs text-[#8d93a1]" aria-hidden="true"></i>
                    <input
                        type="search"
                        name="search"
                        placeholder="Buscar licencias, software..."
                        aria-label="Buscar productos"
                        class="w-full bg-transparent text-[13px] text-[#f4f3ee] placeholder-[#7f8694] focus:outline-none"
                    >
                    <button type="submit" aria-label="Buscar" class="text-[#ff9a7d] hover:text-white text-xs font-bold shrink-0">
                        <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                    </button>
                </form>
            </div>

            <!-- Scrollable Content -->
            <div class="tk-mobile-drawer__scroll flex-1 overflow-y-auto px-4 py-4 space-y-5">
                <!-- Categorías -->
                <section aria-label="Categorías">
                    <div class="flex items-center justify-between px-2 mb-2">
                        <span class="text-[11px] font-bold uppercase tracking-[0.1em] text-[#8d93a1]">Categorías</span>
                        <a href="{{ route('products.index') }}" @click="mobileOpen = false" class="text-[11px] font-bold text-[#ff9a7d] hover:text-white transition-colors">Ver todo →</a>
                    </div>
                    <div class="space-y-0.5">
                        @foreach($menuCategories as $category)
                            @php $isCatActive = request('category') === $category->slug; @endphp
                            <a
                                href="{{ route('products.index', ['category' => $category->slug]) }}"
                                @click="mobileOpen = false"
                                class="tk-mobile-drawer__link {{ $isCatActive ? 'is-active' : '' }}"
                            >
                                <span class="tk-mobile-drawer__icon" aria-hidden="true">
                                    <i class="{{ $resolveMobileCategoryIcon($category) }}"></i>
                                </span>
                                <span class="truncate">{{ $category->name }}</span>
                                <i class="fa-solid fa-chevron-right tk-mobile-drawer__chevron" aria-hidden="true"></i>
                            </a>
                        @endforeach
                    </div>
                </section>

                <!-- Explorar -->
                <section aria-label="Explorar" class="pt-3 border-t border-white/[0.07]">
                    <div class="px-2 mb-2 text-[11px] font-bold uppercase tracking-[0.1em] text-[#8d93a1]">Explorar</div>
                    <div class="grid grid-cols-2 gap-2">
                        <a href="{{ route('blog.index') }}" @click="mobileOpen = false" class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl bg-white/[0.04] border border-white/[0.07] text-[13px] font-semibold text-[#d6d9e0] hover:text-white hover:border-white/15 transition-colors">
                            <i class="fa-solid fa-newspaper text-[#f9af69] text-sm" aria-hidden="true"></i>
                            <span>Blog</span>
                        </a>
                        <a href="{{ route('contact') }}" @click="mobileOpen = false" class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl bg-white/[0.04] border border-white/[0.07] text-[13px] font-semibold text-[#d6d9e0] hover:text-white hover:border-white/15 transition-colors">
                            <i class="fa-solid fa-envelope text-[#f9af69] text-sm" aria-hidden="true"></i>
                            <span>Contacto</span>
                        </a>
                    </div>
                </section>

                <!-- Moneda -->
                <section aria-label="Moneda" class="pt-3 border-t border-white/[0.07]">
                    <div class="px-2 mb-2 text-[11px] font-bold uppercase tracking-[0.1em] text-[#8d93a1]">Moneda</div>
                    <div class="grid grid-cols-4 gap-1 p-1 rounded-xl bg-[#181b23] border border-white/[0.08]">
                        @foreach(['USD' => 'us', 'COP' => 'co', 'MXN' => 'mx', 'EUR' => 'eu'] as $code => $flag)
                            <a
                                href="?currency={{ $code }}"
                                @if($activeCurrency === $code) aria-current="true" @endif
                                class="flex items-center justify-center gap-1.5 py-2 rounded-lg text-[11px] font-bold transition-colors {{ $activeCurrency === $code ? 'bg-[#e8552e] text-white' : 'text-[#9ca3af] hover:text-white hover:bg-white/[0.05]' }}"
                            >
                                <img src="https://flagcdn.com/w20/{{ $flag }}.png" width="14" class="rounded-[2px]" alt="">
                                <span>{{ $code }}</span>
                            </a>
                        @endforeach
                    </div>
                </section>

                <!-- Mi Cuenta -->
                <section aria-label="Mi cuenta" class="pt-3 border-t border-white/[0.07]">
                    <div class="px-2 mb-2 text-[11px] font-bold uppercase tracking-[0.1em] text-[#8d93a1]">Mi Cuenta</div>
                    @auth
                        <div class="p-3 rounded-xl bg-[#181b23] border border-white/[0.08] space-y-2.5">
                            <div class="flex items-center gap-2.5">
                                <span class="grid w-9 h-9 place-items-center rounded-lg bg-[#e8552e]/20 border border-[#e8552e]/35 text-[#ff9a7d] font-bold text-sm shrink-0">
                                    {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                                </span>
                                <div class="min-w-0">
                                    <p class="text-[13px] font-bold text-white truncate">{{ auth()->user()->name }}</p>
                                    <p class="text-[11px] text-[#8d93a1] truncate">{{ auth()->user()->email }}</p>
                                </div>
                            </div>

                            <div class="grid grid-cols-2 gap-1.5">
                                <a href="{{ route('customer.dashboard') }}" @click="mobileOpen = false" class="flex items-center gap-2 px-2.5 py-2 rounded-lg bg-white/[0.04] hover:bg-white/[0.08] text-[12px] font-semibold text-[#d6d9e0] hover:text-white transition-colors">
                                    <i class="fa-solid fa-gauge-high text-[#8d93a1]" aria-hidden="true"></i>
                                    <span>Panel</span>
                                </a>
                                <a href="{{ route('customer.profile') }}" @click="mobileOpen = false" class="flex items-center gap-2 px-2.5 py-2 rounded-lg bg-white/[0.04] hover:bg-white/[0.08] text-[12px] font-semibold text-[#d6d9e0] hover:text-white transition-colors">
                                    <i class="fa-solid fa-user-gear text-[#8d93a1]" aria-hidden="true"></i>
                                    <span>Mi Perfil</span>
                                </a>
                                <a href="{{ route('customer.orders') }}" @click="mobileOpen = false" class="flex items-center gap-2 px-2.5 py-2 rounded-lg bg-white/[0.04] hover:bg-white/[0.08] text-[12px] font-semibold text-[#d6d9e0] hover:text-white transition-colors">
                                    <i class="fa-solid fa-box-open text-[#8d93a1]" aria-hidden="true"></i>
                                    <span>Pedidos</span>
                                </a>
                                <a href="{{ route('customer.wishlist') }}" @click="mobileOpen = false" class="flex items-center gap-2 px-2.5 py-2 rounded-lg bg-white/[0.04] hover:bg-white/[0.08] text-[12px] font-semibold text-[#d6d9e0] hover:text-white transition-colors">
                                    <i class="fa-solid fa-heart text-[#8d93a1]" aria-hidden="true"></i>
                                    <span>Favoritos</span>
                                </a>
                            </div>

                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="w-full flex items-center justify-center gap-2 py-2 rounded-lg bg-red-500/10 hover:bg-red-500/20 border border-red-500/20 text-[12px] font-bold text-red-300 transition-colors">
                                    <i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i>
                                    <span>Cerrar sesión</span>
                                </button>
                            </form>
                        </div>
                    @else
                        <div class="grid grid-cols-2 gap-2">
                            <a href="{{ route('login') }}" @click="mobileOpen = false" class="flex items-center justify-center gap-2 py-2.5 px-3 rounded-xl bg-white/[0.06] border border-white/10 text-[13px] font-bold text-[#f4f3ee] hover:bg-white/10 transition-colors">
                                <i class="fa-solid fa-arrow-right-to-bracket text-xs" aria-hidden="true"></i>
                                <span>Ingresar</span>
                            </a>
                            <a href="{{ route('register') }}" @click="mobileOpen = false" class="flex items-center justify-center gap-2 py-2.5 px-3 rounded-xl bg-[#e8552e]/15 border border-[#e8552e]/40 text-[13px] font-bold text-[#ffb29c] hover:bg-[#e8552e]/25 hover:text-white transition-colors">
                                <i class="fa-solid fa-user-plus text-xs" aria-hidden="true"></i>
                                <span>Crear cuenta</span>
                            </a>
                        </div>
                    @endauth
                </section>
            </div>

            <!-- Drawer Footer -->
            <div class="p-4 border-t border-white/[0.08] bg-[#14161e] shrink-0 mb-[64px] sm:mb-0">
                <a href="{{ url('/') }}#deals" @click="mobileOpen = false" class="flex items-center justify-between w-full px-4 py-3.5 bg-[#e8552e] hover:bg-[#d64822] text-white text-[14px] font-extrabold rounded-xl shadow-[0_10px_24px_-8px_rgba(0,0,0,0.65)] transition-colors">
                    <span class="inline-flex items-center gap-2.5">
                        <i class="fa-solid fa-fire text-[#fde68a]" aria-hidden="true"></i>
                        <span>Top Ofertas</span>
                    </span>
                    <i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
                </a>
            </div>
        </aside>
    </div>

    <!-- Floating Bottom Navigation (Mobile Only) -->
    <div class="sm:hidden fixed bottom-0 left-0 right-0 bg-[#12141d]/95 backdrop-blur-md border-t border-white/10 z-[60] px-6 py-2.5 flex items-center justify-between pb-safe shadow-[0_-8px_20px_-5px_rgba(0,0,0,0.3)]">
        <a href="{{ route('home') }}" class="flex flex-col items-center gap-1 {{ request()->routeIs('home') ? 'text-[#e8552e]' : 'text-gray-400 hover:text-gray-200' }} transition-colors">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
            <span class="text-[9px] font-bold tracking-wide">INICIO</span>
        </a>
        <button @click="searchOpen = !searchOpen" class="flex flex-col items-center gap-1 text-gray-400 hover:text-gray-200 transition-colors">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            <span class="text-[9px] font-bold tracking-wide">BUSCAR</span>
        </button>
        <a href="{{ route('cart.index') }}" class="flex flex-col items-center gap-1 {{ request()->routeIs('cart.*') ? 'text-[#e8552e]' : 'text-gray-400 hover:text-gray-200' }} transition-colors relative">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
            <livewire:layout.cart-count />
            <span class="text-[9px] font-bold tracking-wide">CARRITO</span>
        </a>
        @auth
        <a href="{{ route('customer.dashboard') }}" class="flex flex-col items-center gap-1 {{ request()->routeIs('customer.*') ? 'text-[#e8552e]' : 'text-gray-400 hover:text-gray-200' }} transition-colors">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
            <span class="text-[9px] font-bold tracking-wide">CUENTA</span>
        </a>
        @else
        <a href="{{ route('login') }}" class="flex flex-col items-center gap-1 text-gray-400 hover:text-gray-200 transition-colors">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
            <span class="text-[9px] font-bold tracking-wide">INGRESAR</span>
        </a>
        @endauth
    </div>
</nav>
