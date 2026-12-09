@extends('layouts.app')

@section('title', 'Recuperar Contraseña | TodoKeys')

@section('content')
<div class="auth-login">
    @include('auth.partials.product-backdrop')

    <div class="auth-login__container">
        <div class="auth-login__card">
            <div class="auth-login__header">
                <div class="auth-login__badge">
                    <i class="fa-solid fa-shield-halved" aria-hidden="true"></i>
                </div>
                <h1 class="auth-login__title">Recuperar contraseña</h1>
                <p class="auth-login__subtitle">Ingresa tu correo y te enviaremos un enlace para restablecerla</p>
            </div>

            @if(session('status'))
            <div class="mb-5 p-3.5 rounded-xl bg-emerald-500/15 border border-emerald-400/30 text-emerald-200 text-sm font-medium flex items-start gap-2.5" role="status">
                <i class="fa-solid fa-circle-check mt-0.5 text-emerald-400" aria-hidden="true"></i>
                <span>{{ session('status') }}</span>
            </div>
            @endif

            <form method="POST" action="{{ route('password.email') }}">
                @csrf
                <div class="space-y-5">
                    <div>
                        <label for="forgot-email" class="auth-login__label">Correo electrónico</label>
                        <div class="auth-login__input-wrap">
                            <span class="auth-login__input-icon"><i class="fa-solid fa-envelope" aria-hidden="true"></i></span>
                            <input id="forgot-email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email"
                                class="auth-login__input" placeholder="tu@email.com">
                        </div>
                        @error('email')
                        <p class="text-[#ff8f73] text-xs mt-1.5 font-semibold flex items-center gap-1.5">
                            <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i> {{ $message }}
                        </p>
                        @enderror
                    </div>

                    <button type="submit" class="auth-login__submit">
                        Enviar enlace de recuperación <i class="fa-solid fa-paper-plane" aria-hidden="true"></i>
                    </button>
                </div>
            </form>

            <p class="mt-6 text-center text-sm text-[#a6a8b1] font-medium">
                <a href="{{ route('login') }}" class="inline-flex items-center gap-1.5 text-[#f9af69] hover:text-[#ff9142] font-bold transition-colors">
                    <i class="fa-solid fa-arrow-left text-xs" aria-hidden="true"></i> Volver al inicio de sesión
                </a>
            </p>
        </div>
    </div>
</div>
@endsection
