@extends('layouts.app')

@section('title', 'Iniciar Sesión | TodoKeys')

@php
    $siteName = \App\Models\Setting::get('site_name', 'TodoKeys');
@endphp

@section('content')
<div class="auth-login">
    @include('auth.partials.product-backdrop')

    <div class="auth-login__container">
        <div class="auth-login__card" x-data="{ showPassword: false }">
            <div class="auth-login__header">
                <div class="auth-login__badge">
                    <i class="fa-solid fa-key" aria-hidden="true"></i>
                </div>
                <h1 class="auth-login__title">Bienvenido a {{ $siteName }}</h1>
                <p class="auth-login__subtitle">Accede a tus licencias digitales y pedidos al instante</p>
            </div>

            @if(session('status'))
            <div class="mb-5 p-3.5 rounded-xl bg-emerald-500/15 border border-emerald-400/30 text-emerald-200 text-sm font-medium flex items-start gap-2.5" role="status">
                <i class="fa-solid fa-circle-check mt-0.5 text-emerald-400" aria-hidden="true"></i>
                <span>{{ session('status') }}</span>
            </div>
            @endif

            <form method="POST" action="{{ route('login') }}">
                @csrf
                <div class="space-y-5">
                    <div>
                        <label for="login-email" class="auth-login__label">Correo electrónico</label>
                        <div class="auth-login__input-wrap">
                            <span class="auth-login__input-icon"><i class="fa-solid fa-envelope" aria-hidden="true"></i></span>
                            <input id="login-email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email"
                                class="auth-login__input" placeholder="tu@email.com">
                        </div>
                        @error('email')
                        <p class="text-[#ff8f73] text-xs mt-1.5 font-semibold flex items-center gap-1.5">
                            <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i> {{ $message }}
                        </p>
                        @enderror
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <label for="login-password" class="auth-login__label !mb-0">Contraseña</label>
                            @if(Route::has('password.request'))
                            <a href="{{ route('password.request') }}" class="text-xs font-bold text-[#f9af69] hover:text-[#ff9142] transition-colors">¿Olvidaste tu contraseña?</a>
                            @endif
                        </div>
                        <div class="auth-login__input-wrap">
                            <span class="auth-login__input-icon"><i class="fa-solid fa-lock" aria-hidden="true"></i></span>
                            <input id="login-password" :type="showPassword ? 'text' : 'password'" name="password" required autocomplete="current-password"
                                class="auth-login__input auth-login__input--password" placeholder="••••••••">
                            <button type="button" class="auth-login__toggle-pass" @click="showPassword = !showPassword" :aria-label="showPassword ? 'Ocultar contraseña' : 'Ver contraseña'">
                                <i class="fa-regular" :class="showPassword ? 'fa-eye-slash' : 'fa-eye'" aria-hidden="true"></i>
                            </button>
                        </div>
                        @error('password')
                        <p class="text-[#ff8f73] text-xs mt-1.5 font-semibold flex items-center gap-1.5">
                            <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i> {{ $message }}
                        </p>
                        @enderror
                    </div>

                    <div class="flex items-center pt-1">
                        <label class="flex items-center gap-2.5 cursor-pointer group/checkbox">
                            <div class="relative flex items-center justify-center">
                                <input type="checkbox" name="remember" class="peer sr-only" {{ old('remember') ? 'checked' : '' }}>
                                <div class="w-5 h-5 rounded-md border border-white/25 bg-white/5 peer-checked:bg-[#e8552e] peer-checked:border-[#e8552e] transition-all"></div>
                                <i class="fa-solid fa-check text-white text-[11px] absolute opacity-0 peer-checked:opacity-100 transition-opacity" aria-hidden="true"></i>
                            </div>
                            <span class="text-sm text-[#c4c6cf] group-hover/checkbox:text-white transition-colors font-medium">Mantener sesión iniciada</span>
                        </label>
                    </div>

                    @if(env('RECAPTCHA_SITE_KEY'))
                        <div class="pt-1">
                            <div class="g-recaptcha flex justify-center" data-sitekey="{{ env('RECAPTCHA_SITE_KEY') }}"></div>
                            @error('g-recaptcha-response')
                            <p class="text-[#ff8f73] text-xs mt-1.5 font-semibold flex items-center justify-center gap-1.5">
                                <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i> {{ $message }}
                            </p>
                            @enderror
                        </div>
                    @endif

                    <button type="submit" class="auth-login__submit">
                        Iniciar Sesión <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                    </button>
                </div>
            </form>

            <div class="auth-login__divider">
                <span>o continúa con</span>
            </div>

            <a href="{{ route('auth.google') }}" class="auth-login__google">
                <svg class="w-4 h-4" viewBox="0 0 24 24" aria-hidden="true">
                    <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                    <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                    <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"/>
                    <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/>
                </svg>
                Continuar con Google
            </a>

            <p class="mt-6 text-center text-sm text-[#a6a8b1] font-medium">
                ¿No tienes cuenta?
                <a href="{{ route('register') }}" class="text-[#f9af69] hover:text-[#ff9142] font-bold transition-colors">Crear una cuenta gratis</a>
            </p>
        </div>
    </div>
</div>
@endsection

@push('scripts')
@if(env('RECAPTCHA_SITE_KEY'))
    <script src="https://www.google.com/recaptcha/api.js" async defer></script>
@endif
@endpush
