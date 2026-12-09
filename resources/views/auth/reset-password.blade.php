@extends('layouts.app')

@section('title', 'Restablecer Contraseña | TodoKeys')

@section('content')
<div class="auth-login">
    @include('auth.partials.product-backdrop')

    <div class="auth-login__container">
        <div class="auth-login__card" x-data="{ showPassword: false }">
            <div class="auth-login__header">
                <div class="auth-login__badge">
                    <i class="fa-solid fa-key" aria-hidden="true"></i>
                </div>
                <h1 class="auth-login__title">Nueva contraseña</h1>
                <p class="auth-login__subtitle">Elige una contraseña segura para recuperar el acceso a tu cuenta</p>
            </div>

            <form method="POST" action="{{ route('password.update') }}">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">

                <div class="space-y-4">
                    <div>
                        <label for="reset-email" class="auth-login__label">Correo electrónico</label>
                        <div class="auth-login__input-wrap">
                            <span class="auth-login__input-icon"><i class="fa-solid fa-envelope" aria-hidden="true"></i></span>
                            <input id="reset-email" type="email" name="email" value="{{ old('email', request('email')) }}" required autofocus autocomplete="email"
                                class="auth-login__input" placeholder="tu@email.com">
                        </div>
                        @error('email')
                        <p class="text-[#ff8f73] text-xs mt-1.5 font-semibold flex items-center gap-1.5">
                            <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i> {{ $message }}
                        </p>
                        @enderror
                    </div>

                    <div>
                        <label for="reset-password" class="auth-login__label">Nueva contraseña</label>
                        <div class="auth-login__input-wrap">
                            <span class="auth-login__input-icon"><i class="fa-solid fa-lock" aria-hidden="true"></i></span>
                            <input id="reset-password" :type="showPassword ? 'text' : 'password'" name="password" required autocomplete="new-password"
                                class="auth-login__input auth-login__input--password" placeholder="Mínimo 8 caracteres">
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

                    <div>
                        <label for="reset-password-confirmation" class="auth-login__label">Confirmar contraseña</label>
                        <div class="auth-login__input-wrap">
                            <span class="auth-login__input-icon"><i class="fa-solid fa-shield-check" aria-hidden="true"></i></span>
                            <input id="reset-password-confirmation" :type="showPassword ? 'text' : 'password'" name="password_confirmation" required autocomplete="new-password"
                                class="auth-login__input" placeholder="Repite tu contraseña">
                        </div>
                    </div>

                    <button type="submit" class="auth-login__submit mt-2">
                        Guardar nueva contraseña <i class="fa-solid fa-check" aria-hidden="true"></i>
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
