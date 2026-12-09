@extends('layouts.app')

@section('title', 'Estado del Sistema | TodoKeys')
@section('description', 'Consulta en tiempo real la disponibilidad de la tienda, entrega automática de licencias y pasarelas de pago.')

@section('content')
<div class="bg-[#f5f4f0] min-h-[75vh] py-12 px-4" style="font-family: 'Manrope', sans-serif;">
    <div class="max-w-4xl mx-auto">
        <header class="mb-8 flex flex-wrap items-end justify-between gap-4 pb-6 border-b border-[#dedcd3]">
            <div>
                <h1 class="text-3xl sm:text-4xl font-extrabold text-[#12141a] tracking-tight" style="font-family: 'Bricolage Grotesque', sans-serif;">
                    Estado del sistema<span class="text-[#e8552e]">.</span>
                </h1>
                <p class="text-sm sm:text-base text-[#535862] mt-2">Disponibilidad operativa de entrega automática, pasarelas y tasa de cambio.</p>
            </div>
            <span class="inline-flex items-center gap-2 px-4 py-2 rounded-full text-xs font-extrabold {{ $dbOk ? 'bg-[#d8f5df] text-[#176336]' : 'bg-[#fbe9e5] text-[#943d2d]' }}">
                <span class="w-2 h-2 rounded-full {{ $dbOk ? 'bg-[#27a85d]' : 'bg-[#e8552e]' }}"></span>
                {{ $dbOk ? 'Todos los sistemas operativos' : 'Incidencia detectada' }}
            </span>
        </header>

        <section class="bg-white rounded-2xl border border-[#dedcd3] overflow-hidden mb-8">
            <div class="px-6 py-4 border-b border-[#eeece6]">
                <h2 class="text-base font-extrabold text-[#12141a]">Servicios principales</h2>
            </div>
            <div class="divide-y divide-[#eeece6]">
                @foreach($services as $service)
                <div class="px-6 py-4 flex items-center justify-between gap-4">
                    <div>
                        <div class="font-bold text-sm text-[#12141a]">{{ $service['name'] }}</div>
                        <div class="text-xs text-[#646a72] mt-0.5">{{ $service['detail'] }}</div>
                    </div>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold shrink-0 {{ $service['operational'] ? 'bg-[#d8f5df] text-[#176336]' : 'bg-[#f4f3ee] text-[#535862]' }}">
                        <i class="fa-solid {{ $service['operational'] ? 'fa-circle-check' : 'fa-circle-minus' }}" aria-hidden="true"></i>
                        {{ $service['operational'] ? 'Operativo' : 'En pausa' }}
                    </span>
                </div>
                @endforeach
            </div>
        </section>

        <section class="bg-white rounded-2xl border border-[#dedcd3] overflow-hidden mb-8">
            <div class="px-6 py-4 border-b border-[#eeece6]">
                <h2 class="text-base font-extrabold text-[#12141a]">Pasarelas de pago</h2>
            </div>
            <div class="divide-y divide-[#eeece6]">
                @foreach($gateways as $gateway)
                <div class="px-6 py-4 flex items-center justify-between gap-4">
                    <div>
                        <div class="font-bold text-sm text-[#12141a]">{{ $gateway['name'] }}</div>
                        <div class="text-xs text-[#646a72] mt-0.5">{{ $gateway['detail'] }}</div>
                    </div>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold shrink-0 {{ $gateway['enabled'] ? 'bg-[#d8f5df] text-[#176336]' : 'bg-[#f4f3ee] text-[#535862]' }}">
                        {{ $gateway['enabled'] ? 'Habilitada' : 'No habilitada' }}
                    </span>
                </div>
                @endforeach
            </div>
        </section>

        <div class="bg-[#12141a] text-[#f4f3ee] rounded-2xl p-6 sm:p-8 flex flex-wrap items-center justify-between gap-4">
            <div>
                <h3 class="text-lg font-extrabold text-white" style="font-family: 'Bricolage Grotesque', sans-serif;">¿Necesitas ayuda con un pedido?</h3>
                <p class="text-xs sm:text-sm text-[#b7b5b1] mt-1">Revisa las guías rápidas o escríbenos directamente desde soporte.</p>
            </div>
            <div class="flex flex-wrap gap-3">
                <a href="{{ route('help-center') }}" class="px-4 py-2.5 rounded-full border border-white/20 text-xs font-bold text-white hover:bg-white/10 transition-colors">Centro de ayuda</a>
                <a href="{{ route('contact') }}" class="px-5 py-2.5 rounded-full bg-[#e8552e] text-xs font-bold text-white hover:bg-[#ff6b42] transition-colors">Contactar soporte</a>
            </div>
        </div>
    </div>
</div>
@endsection
