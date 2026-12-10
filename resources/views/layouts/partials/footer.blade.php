<footer class="store-footer mt-20">
    <div class="store-footer__glow" aria-hidden="true"></div>
    <div class="store-footer__inner max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 py-16">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-10">
            <div class="lg:col-span-2">
                @php
                    $footerLogo = \App\Models\Setting::get('logo');
                    $footerSiteName = \App\Models\Setting::get('site_name', 'TodoKeys');
                    $footerBrandText = \App\Models\Setting::get('logo_text') ?: $footerSiteName;
                    $footerBrandIcon = \App\Models\Setting::get('logo_icon', \App\Support\BrandIconCatalog::DEFAULT_ICON);
                    $footerBrandMode = \App\Models\Setting::get('logo_mode') ?: ($footerLogo ? 'image' : 'icon_text');
                @endphp
                <a href="{{ route('home') }}" class="inline-flex items-center gap-2.5 mb-4">
                    @if($footerLogo && $footerBrandMode === 'image')
                        <img src="{{ asset('storage/settings/' . $footerLogo) }}" alt="{{ $footerBrandText }}" class="max-h-9 w-auto object-contain">
                    @elseif($footerLogo && $footerBrandMode === 'image_text')
                        <img src="{{ asset('storage/settings/' . $footerLogo) }}" alt="" class="max-h-9 w-auto object-contain">
                        <span class="text-xl font-black tracking-tight text-white" style="font-family: 'Bricolage Grotesque', sans-serif;">{{ $footerBrandText }}</span>
                    @else
                        <div class="w-9 h-9 bg-[#e8552e] rounded-xl flex items-center justify-center text-white">
                            {!! \App\Support\BrandIconCatalog::svg($footerBrandIcon, 18) !!}
                        </div>
                        <span class="text-xl font-black tracking-tight text-white" style="font-family: 'Bricolage Grotesque', sans-serif;">{{ $footerBrandText }}</span>
                    @endif
                </a>
                <p class="text-sm text-gray-400 mb-6 max-w-sm">Tu tienda de confianza para licencias digitales, software original y gift cards al mejor precio. Entrega instantánea garantizada.</p>
                <div class="flex gap-3">
                    <a href="#" class="w-10 h-10 bg-white/5 hover:bg-white/10 rounded-xl flex items-center justify-center text-gray-400 hover:text-white transition-all">
                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M24 4.557c-.883.392-1.832.656-2.828.775 1.017-.609 1.798-1.574 2.165-2.724-.951.564-2.005.974-3.127 1.195-.897-.957-2.178-1.555-3.594-1.555-3.179 0-5.515 2.966-4.797 6.045-4.091-.205-7.719-2.165-10.148-5.144-1.29 2.213-.669 5.108 1.523 6.574-.806-.026-1.566-.247-2.229-.616-.054 2.281 1.581 4.415 3.949 4.89-.693.188-1.452.232-2.224.084.626 1.956 2.444 3.379 4.6 3.419-2.07 1.623-4.678 2.348-7.29 2.04 2.179 1.397 4.768 2.212 7.548 2.212 9.142 0 14.307-7.721 13.995-14.646.962-.695 1.797-1.562 2.457-2.549z"/></svg>
                    </a>
                    <a href="#" class="w-10 h-10 bg-white/5 hover:bg-white/10 rounded-xl flex items-center justify-center text-gray-400 hover:text-white transition-all">
                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M20.317 4.37a19.791 19.791 0 00-4.885-1.515.074.074 0 00-.079.037c-.21.375-.444.864-.608 1.25a18.27 18.27 0 00-5.487 0 12.64 12.64 0 00-.617-1.25.077.077 0 00-.079-.037A19.736 19.736 0 003.677 4.37a.07.07 0 00-.032.027C.533 9.046-.32 13.58.099 18.057a.082.082 0 00.031.057 19.9 19.9 0 005.993 3.03.078.078 0 00.084-.028c.462-.63.874-1.295 1.226-1.994.021-.041.001-.09-.041-.106a13.107 13.107 0 01-1.872-.892.077.077 0 01-.008-.128 10.2 10.2 0 00.372-.292.074.074 0 01.077-.01c3.928 1.793 8.18 1.793 12.062 0a.074.074 0 01.078.01c.12.098.246.198.373.292a.077.077 0 01-.006.127 12.299 12.299 0 01-1.873.892.077.077 0 00-.041.107c.36.698.772 1.362 1.225 1.993a.076.076 0 00.084.028 19.839 19.839 0 006.002-3.03.077.077 0 00.032-.054c.5-5.177-.838-9.674-3.549-13.66a.061.061 0 00-.031-.03z"/></svg>
                    </a>
                    <a href="#" class="w-10 h-10 bg-white/5 hover:bg-white/10 rounded-xl flex items-center justify-center text-gray-400 hover:text-white transition-all">
                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"/></svg>
                    </a>
                </div>
            </div>

            <div>
                <h3 class="text-[13px] font-bold text-white mb-4 uppercase tracking-wider">Productos</h3>
                <ul class="space-y-3">
                    <li><a href="{{ route('products.index', ['category' => 'software']) }}" class="text-sm text-gray-400 hover:text-white transition-colors">Software</a></li>
                    <li><a href="{{ route('products.index', ['category' => 'juegos']) }}" class="text-sm text-gray-400 hover:text-white transition-colors">Juegos</a></li>
                    <li><a href="{{ route('products.index', ['category' => 'gift-cards']) }}" class="text-sm text-gray-400 hover:text-white transition-colors">Gift Cards</a></li>
                    <li><a href="{{ route('products.index', ['category' => 'streaming']) }}" class="text-sm text-gray-400 hover:text-white transition-colors">Streaming</a></li>
                    <li><a href="{{ route('products.index') }}" class="text-sm text-[#f9af69] hover:text-[#e8552e] font-bold transition-colors">Ofertas</a></li>
                </ul>
            </div>

            <div>
                <h3 class="text-[13px] font-bold text-white mb-4 uppercase tracking-wider">Soporte</h3>
                <ul class="space-y-3">
                    <li><a href="{{ route('help-center') }}" class="text-sm text-gray-400 hover:text-white transition-colors">Centro de Ayuda</a></li>
                    <li><a href="{{ route('contact') }}" class="text-sm text-gray-400 hover:text-white transition-colors">Contacto</a></li>
                    <li><a href="{{ route('blog.index') }}" class="text-sm text-gray-400 hover:text-white transition-colors">Blog</a></li>
                    <li><a href="{{ route('system-status') }}" class="text-sm text-gray-400 hover:text-white transition-colors">Estado del Sistema</a></li>
                </ul>
            </div>

            <div>
                <h3 class="text-[13px] font-bold text-white mb-4 uppercase tracking-wider">Legal</h3>
                <ul class="space-y-3">
                    <li><a href="{{ route('legal.terms') }}" class="text-sm text-gray-400 hover:text-white transition-colors">Términos de Servicio</a></li>
                    <li><a href="{{ route('legal.privacy') }}" class="text-sm text-gray-400 hover:text-white transition-colors">Política de Privacidad</a></li>
                    <li><a href="{{ route('legal.refunds') }}" class="text-sm text-gray-400 hover:text-white transition-colors">Política de Reembolso</a></li>
                    <li><a href="{{ route('legal.cookies') }}" class="text-sm text-gray-400 hover:text-white transition-colors">Cookie Policy</a></li>
                </ul>
            </div>
        </div>

        <div class="mt-12 pt-8 border-t border-white/10">
            <div class="flex flex-col md:flex-row items-center justify-between gap-6">
                <div class="flex items-center gap-4">
                    <p class="text-sm text-gray-500">&copy; {{ date('Y') }} TodoKeys. Todos los derechos reservados.</p>
                </div>
                
                <div class="flex flex-col sm:flex-row items-center gap-6">
                    <!-- Currency Switcher -->
                    <div class="flex items-center gap-1 bg-[#1a1d29] border border-white/10 p-1 rounded-xl">
                        @php
                            $footCurr = session('currency', 'USD');
                        @endphp
                        <a href="{{ route('currency.change', 'USD') }}" class="px-2.5 py-1.5 text-xs font-bold rounded-lg transition-all {{ $footCurr === 'USD' ? 'bg-white text-gray-900 shadow-sm' : 'text-gray-400 hover:text-white' }}">
                            🇺🇸 USD
                        </a>
                        <a href="{{ route('currency.change', 'COP') }}" class="px-2.5 py-1.5 text-xs font-bold rounded-lg transition-all {{ $footCurr === 'COP' ? 'bg-white text-gray-900 shadow-sm' : 'text-gray-400 hover:text-white' }}">
                            🇨🇴 COP
                        </a>
                        <a href="{{ route('currency.change', 'MXN') }}" class="px-2.5 py-1.5 text-xs font-bold rounded-lg transition-all {{ $footCurr === 'MXN' ? 'bg-white text-gray-900 shadow-sm' : 'text-gray-400 hover:text-white' }}">
                            🇲🇽 MXN
                        </a>
                        <a href="{{ route('currency.change', 'EUR') }}" class="px-2.5 py-1.5 text-xs font-bold rounded-lg transition-all {{ $footCurr === 'EUR' ? 'bg-white text-gray-900 shadow-sm' : 'text-gray-400 hover:text-white' }}">
                            🇪🇺 EUR
                        </a>
                    </div>

                    <!-- Payment Methods -->
                    <div class="flex items-center gap-2">
                        <div class="h-8 px-3 flex items-center bg-white border border-transparent rounded-lg shadow-sm">
                            <span class="text-xs font-bold text-[#003087] italic">PayPal</span>
                        </div>
                        <div class="h-8 px-3 flex items-center bg-white border border-transparent rounded-lg shadow-sm">
                            <span class="text-xs font-bold text-[#009EE3]">Mercado Pago</span>
                        </div>
                        <div class="h-8 px-3 flex items-center bg-white border border-transparent rounded-lg shadow-sm">
                            <span class="text-xs font-bold text-[#12141a]">Wompi</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</footer>
