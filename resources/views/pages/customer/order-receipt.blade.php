<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Comprobante {{ $order->order_number }} | {{ \App\Models\Setting::get('site_name', 'TodoKeys') }}</title>
    @vite(['resources/css/app.css'])
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome-pro/css/all.min.css') }}">
    <style>
        body { font-family: 'Manrope', sans-serif; background: #f5f4f0; color: #12141a; }
        @media print {
            body { background: #fff !important; }
            .receipt-actions { display: none !important; }
            .receipt-sheet { box-shadow: none !important; border: 0 !important; margin: 0 !important; max-width: 100% !important; }
        }
    </style>
</head>
<body class="py-8 px-4">
    <div class="max-w-3xl mx-auto">
        <div class="receipt-actions flex flex-wrap items-center justify-between gap-3 mb-6">
            <a href="{{ route('customer.orders.show', $order) }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-white border border-[#dedcd3] text-xs font-bold text-[#12141a] hover:border-[#12141a]">
                <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Volver al pedido
            </a>
            <button type="button" onclick="window.print()" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-[#12141a] hover:bg-[#e8552e] text-white text-xs font-bold cursor-pointer transition-colors">
                <i class="fa-solid fa-print" aria-hidden="true"></i> Imprimir o guardar PDF
            </button>
        </div>

        <article class="receipt-sheet bg-white rounded-2xl border border-[#dedcd3] shadow-sm overflow-hidden">
            <header class="bg-[#12141a] text-white px-8 py-7 flex flex-wrap items-start justify-between gap-6">
                <div>
                    <div class="inline-flex items-center gap-2.5 mb-2">
                        <span class="w-8 h-8 rounded-lg bg-[#e8552e] grid place-items-center text-white text-sm">
                            <i class="fa-solid fa-key" aria-hidden="true"></i>
                        </span>
                        <span class="text-xl font-extrabold tracking-tight" style="font-family: 'Bricolage Grotesque', sans-serif;">
                            {{ \App\Models\Setting::get('site_name', 'TodoKeys') }}
                        </span>
                    </div>
                    <p class="text-xs text-[#b7b5b1]">Comprobante de compra digital</p>
                </div>
                <div class="text-left sm:text-right">
                    <div class="text-[11px] uppercase tracking-wider text-[#b7b5b1] font-bold">Pedido</div>
                    <div class="text-xl font-extrabold text-[#f9af69]" style="font-family: 'Bricolage Grotesque', sans-serif;">{{ $order->order_number }}</div>
                    <div class="text-xs text-[#b7b5b1] mt-1">{{ $order->created_at->format('d/m/Y H:i') }}</div>
                </div>
            </header>

            <div class="p-8">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 pb-6 mb-6 border-b border-[#eeece6]">
                    <div>
                        <div class="text-[11px] uppercase tracking-wider text-[#646a72] font-bold mb-1">Cliente</div>
                        <div class="text-sm font-extrabold text-[#12141a]">{{ $order->user->name }}</div>
                        <div class="text-xs text-[#535862]">{{ $order->user->email }}</div>
                    </div>
                    <div class="sm:text-right">
                        <div class="text-[11px] uppercase tracking-wider text-[#646a72] font-bold mb-1">Pago y estado</div>
                        <div class="text-sm font-extrabold text-[#12141a] uppercase">{{ $order->payment_method ?? 'N/A' }}</div>
                        <div class="text-xs text-[#535862]">
                            Estado:
                            <strong class="text-[#12141a]">
                                @if($order->status === 'delivered') Entregado
                                @elseif($order->status === 'paid') Pagado
                                @elseif($order->status === 'processing') Procesando
                                @elseif($order->status === 'pending') Pendiente
                                @elseif($order->status === 'cancelled') Cancelado
                                @elseif($order->status === 'refunded') Reembolsado
                                @else {{ ucfirst($order->status) }}
                                @endif
                            </strong>
                        </div>
                    </div>
                </div>

                <table class="w-full text-left border-collapse mb-6">
                    <thead>
                        <tr class="border-b border-[#dedcd3] text-[11px] uppercase tracking-wider text-[#646a72]">
                            <th class="py-3 font-bold">Producto</th>
                            <th class="py-3 font-bold text-center">Cant.</th>
                            <th class="py-3 font-bold text-right">Importe (USD)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#eeece6] text-sm">
                        @foreach($order->items as $item)
                        <tr>
                            <td class="py-3.5 pr-4 font-bold text-[#12141a]">{{ $item->product_name }}</td>
                            <td class="py-3.5 text-center text-[#535862]" style="font-variant-numeric: tabular-nums;">{{ $item->quantity }}</td>
                            <td class="py-3.5 text-right font-bold text-[#12141a]" style="font-variant-numeric: tabular-nums;">${{ number_format($item->price * $item->quantity, 2) }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>

                <div class="ml-auto max-w-xs space-y-2 text-sm border-t border-[#dedcd3] pt-4" style="font-variant-numeric: tabular-nums;">
                    <div class="flex justify-between text-[#535862]">
                        <span>Subtotal</span>
                        <span>${{ number_format($order->subtotal, 2) }}</span>
                    </div>
                    @if($order->discount > 0)
                    <div class="flex justify-between text-[#267347] font-semibold">
                        <span>Descuento</span>
                        <span>-${{ number_format($order->discount, 2) }}</span>
                    </div>
                    @endif
                    @if($order->tax > 0)
                    <div class="flex justify-between text-[#535862]">
                        <span>Impuestos</span>
                        <span>${{ number_format($order->tax, 2) }}</span>
                    </div>
                    @endif
                    <div class="flex justify-between text-base font-extrabold text-[#12141a] pt-2 border-t border-[#eeece6]">
                        <span>Total pagado</span>
                        <span style="font-family: 'Bricolage Grotesque', sans-serif;">${{ number_format($order->total, 2) }} USD</span>
                    </div>
                    @if($order->payment_currency === 'COP' && $order->payment_amount_cop)
                    <div class="flex justify-between text-xs text-[#646a72] pt-1">
                        <span>Equivalente cobrado (COP)</span>
                        <span class="font-bold text-[#12141a]">COP ${{ number_format($order->payment_amount_cop, 0, ',', '.') }}</span>
                    </div>
                    @endif
                </div>

                <p class="mt-8 pt-4 border-t border-[#eeece6] text-xs text-[#646a72]">
                    Por seguridad, las claves y credenciales digitales se consultan exclusivamente en tu área privada «Mis licencias» después de iniciar sesión.
                </p>
            </div>
        </article>
    </div>
</body>
</html>
