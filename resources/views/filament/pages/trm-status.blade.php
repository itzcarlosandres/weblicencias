@php
    $trmFrom = \App\Models\Setting::get('trm_valid_from');
    $trmUntil = \App\Models\Setting::get('trm_valid_until');
    $trmToday = now('America/Bogota')->toDateString();
    $trmCurrent = $trmFrom && $trmUntil && $trmFrom <= $trmToday && $trmUntil >= $trmToday;
@endphp
<div role="status">
    <strong>TRM oficial USD/COP: {{ $trmCurrent ? 'vigente' : 'sin verificar o desactualizada' }}</strong>
    <p>Fuente: Superintendencia Financiera de Colombia, a través de Datos Abiertos Colombia.</p>
    <p>Vigencia: {{ $trmFrom ?: 'desconocida' }} a {{ $trmUntil ?: 'desconocida' }}. Última consulta correcta: {{ \App\Models\Setting::get('trm_last_success', 'sin registro') }}.</p>
    @if(\App\Models\Setting::get('trm_last_error'))<p>{{ \App\Models\Setting::get('trm_last_error') }}</p>@endif
</div>
