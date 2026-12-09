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
    <div x-show="mobileOpen" class="fixed inset-0 z-[100] xl:hidden" style="display: none;">
        <!-- Backdrop -->
        <div x-show="mobileOpen" x-transition.opacity class="fixed inset-0 bg-black/60 backdrop-blur-sm" @click="mobileOpen = false"></div>
        
        <!-- Sidebar -->
        <div x-show="mobileOpen" 
             x-transition:enter="transition ease-out duration-300 transform" 
             x-transition:enter-start="-translate-x-full" 
             x-transition:enter-end="translate-x-0" 
             x-transition:leave="transition ease-in duration-300 transform" 
             x-transition:leave-start="translate-x-0" 
             x-transition:leave-end="-translate-x-full" 
             class="fixed inset-y-0 left-0 w-[280px] sm:w-[320px] bg-[#12141d] shadow-2xl flex flex-col border-r border-white/10">
            
            <div class="p-5 flex items-center justify-between border-b border-white/10 shrink-0">
                @if($siteLogo)
                    <img src="{{ asset('storage/settings/' . $siteLogo) }}" alt="{{ $siteName }}" class="h-6 w-auto object-contain">
                @else
                    <span class="text-xl font-black text-white tracking-tight">{{ $siteName }}</span>
                @endif
                <button @click="mobileOpen = false" class="p-2 text-gray-400 hover:text-white transition-colors bg-white/5 rounded-full">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            
            <div class="flex-1 overflow-y-auto py-6 px-4 space-y-1">
                <div class="px-3 mb-3 text-xs font-bold text-gray-500 uppercase tracking-wider">Categorías</div>
                @php
                    $colors = ['blue', 'purple', 'green', 'yellow', 'red', 'indigo', 'pink', 'teal'];
                @endphp
                @foreach($menuCategories as $index => $category)
                @php $color = $colors[$index % count($colors)]; @endphp
                <a href="{{ route('products.index', ['category' => $category->slug]) }}" class="flex items-center gap-4 px-3 py-3.5 text-[15px] font-bold text-gray-300 hover:text-white hover:bg-{{ $color }}-600/10 rounded-xl transition-colors">
                    <div class="w-9 h-9 rounded-lg bg-{{ $color }}-600/20 text-{{ $color }}-400 flex items-center justify-center text-lg">
                        @if(Str::startsWith($category->icon, 'fa-'))
                            <i class="{{ $category->icon }}"></i>
                        @else
                            {{ $category->icon ?? '📁' }}
                        @endif
                    </div>
                    {{ $category->name }}
                </a>
                @endforeach

                <div class="my-6 border-t border-white/5 mx-3"></div>

                <a href="{{ route('blog.index') }}" class="flex items-center gap-4 px-3 py-3.5 text-[15px] font-bold text-gray-300 hover:text-white hover:bg-white/5 rounded-xl transition-colors">
                    <div class="w-9 h-9 rounded-lg bg-[#e8552e]/20 text-[#f9af69] flex items-center justify-center text-lg">
                        <i class="fa-solid fa-newspaper"></i>
                    </div>
                    Blog y Tutoriales
                </a>
                <a href="{{ route('contact') }}" class="flex items-center gap-4 px-3 py-3.5 text-[15px] font-bold text-gray-300 hover:text-white hover:bg-white/5 rounded-xl transition-colors">
                    <div class="w-9 h-9 rounded-lg bg-[#e8552e]/20 text-[#f9af69] flex items-center justify-center text-lg">
                        <i class="fa-solid fa-envelope"></i>
                    </div>
                    Contacto
                </a>

                <div class="my-6 border-t border-white/5 mx-3"></div>

                <div class="px-3 mb-3 text-xs font-bold text-gray-500 uppercase tracking-wider">Moneda</div>
                <div class="grid grid-cols-2 gap-2 px-3 mb-6">
                    <a href="?currency=USD" class="flex items-center justify-center gap-2 py-2 text-sm font-bold rounded-lg transition-colors {{ $activeCurrency === 'USD' ? 'bg-[#e8552e] text-white' : 'bg-gray-800 text-gray-400 hover:text-white' }}">
                        <img src="https://flagcdn.com/w20/us.png" width="16" class="rounded-sm shadow-sm" alt="USD">
                        USD
                    </a>
                    <a href="?currency=COP" class="flex items-center justify-center gap-2 py-2 text-sm font-bold rounded-lg transition-colors {{ $activeCurrency === 'COP' ? 'bg-[#e8552e] text-white' : 'bg-gray-800 text-gray-400 hover:text-white' }}">
                        <img src="https://flagcdn.com/w20/co.png" width="16" class="rounded-sm shadow-sm" alt="COP">
                        COP
                    </a>
                    <a href="?currency=MXN" class="flex items-center justify-center gap-2 py-2 text-sm font-bold rounded-lg transition-colors {{ $activeCurrency === 'MXN' ? 'bg-[#e8552e] text-white' : 'bg-gray-800 text-gray-400 hover:text-white' }}">
                        <img src="https://flagcdn.com/w20/mx.png" width="16" class="rounded-sm shadow-sm" alt="MXN">
                        MXN
                    </a>
                    <a href="?currency=EUR" class="flex items-center justify-center gap-2 py-2 text-sm font-bold rounded-lg transition-colors {{ $activeCurrency === 'EUR' ? 'bg-[#e8552e] text-white' : 'bg-gray-800 text-gray-400 hover:text-white' }}">
                        <img src="https://flagcdn.com/w20/eu.png" width="16" class="rounded-sm shadow-sm" alt="EUR">
                        EUR
                    </a>
                </div>

                <div class="px-3 mb-3 text-xs font-bold text-gray-500 uppercase tracking-wider">Mi Cuenta</div>
                @auth
                    <a href="{{ route('customer.dashboard') }}" class="flex items-center gap-4 px-3 py-3.5 text-[15px] font-bold text-gray-300 hover:text-white hover:bg-white/5 rounded-xl transition-colors">
                        <div class="w-9 h-9 rounded-lg bg-gray-800 text-gray-400 flex items-center justify-center text-lg"><i class="fa-duotone fa-user"></i></div>
                        Panel de Control
                    </a>
                    <a href="{{ route('customer.profile') }}" class="flex items-center gap-4 px-3 py-3.5 text-[15px] font-bold text-gray-300 hover:text-white hover:bg-white/5 rounded-xl transition-colors">
                        <div class="w-9 h-9 rounded-lg bg-gray-800 text-gray-400 flex items-center justify-center text-lg"><i class="fa-solid fa-user-gear"></i></div>
                        Mi Perfil
                    </a>
                    <a href="{{ route('customer.orders') }}" class="flex items-center gap-4 px-3 py-3.5 text-[15px] font-bold text-gray-300 hover:text-white hover:bg-white/5 rounded-xl transition-colors">
                        <div class="w-9 h-9 rounded-lg bg-gray-800 text-gray-400 flex items-center justify-center text-lg"><i class="fa-duotone fa-box-open"></i></div>
                        Mis Pedidos
                    </a>
                    <a href="{{ route('customer.wishlist') }}" class="flex items-center gap-4 px-3 py-3.5 text-[15px] font-bold text-gray-300 hover:text-white hover:bg-white/5 rounded-xl transition-colors">
                        <div class="w-9 h-9 rounded-lg bg-gray-800 text-gray-400 flex items-center justify-center text-lg"><i class="fa-duotone fa-heart"></i></div>
                        Lista de Deseos
                    </a>
                    <form method="POST" action="{{ route('logout') }}" class="mt-2">
                        @csrf
                        <button type="submit" class="w-full flex items-center gap-4 px-3 py-3.5 text-[15px] font-bold text-red-400 hover:text-red-300 hover:bg-red-500/10 rounded-xl transition-colors">
                            <div class="w-9 h-9 rounded-lg bg-red-500/10 flex items-center justify-center text-lg"><i class="fa-duotone fa-right-from-bracket"></i></div>
                            Cerrar Sesión
                        </button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="flex items-center gap-4 px-3 py-3.5 text-[15px] font-bold text-gray-300 hover:text-white hover:bg-white/5 rounded-xl transition-colors">
                        <div class="w-9 h-9 rounded-lg bg-gray-800 text-gray-400 flex items-center justify-center text-lg"><i class="fa-duotone fa-arrow-right-to-bracket"></i></div>
                        Iniciar Sesión
                    </a>
                    <a href="{{ route('register') }}" class="flex items-center gap-4 px-3 py-3.5 text-[15px] font-bold text-[#f9af69] hover:text-[#ff9142] hover:bg-[#e8552e]/10 rounded-xl transition-colors">
                        <div class="w-9 h-9 rounded-lg bg-[#e8552e]/20 text-[#f9af69] flex items-center justify-center text-lg"><i class="fa-duotone fa-user-plus"></i></div>
                        Registrarse
                    </a>
                @endauth
            </div>
            
            <div class="p-5 border-t border-white/10 bg-[#1a1d29] shrink-0 mb-[68px] sm:mb-0">
                <a href="{{ url('/') }}#deals" @click="mobileOpen = false" class="flex items-center justify-center gap-2 w-full py-4 bg-gradient-to-r from-[#f48024] to-[#ff9845] text-white text-[15px] font-bold rounded-xl shadow-[0_4px_14px_0_rgba(244,128,36,0.39)] hover:shadow-[0_6px_20px_rgba(244,128,36,0.23)] hover:scale-[1.02] transition-all">
                    <i class="fa-duotone fa-fire"></i> Top Ofertas
                </a>
            </div>
        </div>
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
