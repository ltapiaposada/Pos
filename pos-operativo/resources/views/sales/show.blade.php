@extends('layouts.admin')

@section('content')
    @php
        $business = \App\Models\Setting::businessProfile();
        $logoUrl = $business['logo_url'] ?? null;
    @endphp

    <div class="page-header">
        <div class="page-header-row">
            <div>
                <div class="mb-3 flex h-12 w-12 items-center justify-center rounded-xl bg-primary/10 ring-1 ring-primary/20">
                    <x-application-logo :logo-url="$logoUrl" :size="36" class="max-h-9 w-auto object-contain" />
                </div>
                <h1 class="page-title">Venta #{{ $sale->sale_number }}</h1>
                <p class="page-subtitle">Detalle de venta y pagos</p>
            </div>
            <div class="page-actions">
                @can('process_return')
                    <a href="{{ route('returns.create', ['sale_id' => $sale->id]) }}" class="btn btn-outline">
                        Preparar devolución
                    </a>
                @endcan
                <a
                    href="{{ route('sales.ticket', $sale) }}"
                    class="btn btn-primary"
                    onclick="window.open(this.href, 'pos_invoice_popup', 'width=420,height=760,scrollbars=yes,resizable=yes'); return false;"
                >
                    Imprimir ticket
                </a>
            </div>
        </div>
    </div>

    <div class="mt-6 grid gap-4 lg:grid-cols-3">
        <div class="lg:col-span-2 panel">
            <div class="panel-body">
                <h2 class="text-sm font-semibold">Items</h2>
                <div class="overflow-x-auto">
                    <table class="table table-stack table-sm mt-3">
                        <thead>
                            <tr>
                                <th>Producto</th>
                                <th>Cantidad</th>
                                <th>Precio</th>
                                <th>Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($sale->items as $item)
                                <tr>
                                    <td>
                                        {{ $item->product_name }}
                                        @if ($item->serials->isNotEmpty())
                                            <div class="text-xs text-base-content/60">Seriales: {{ $item->serials->pluck('serial_number')->join(', ') }}</div>
                                        @endif
                                        @if ($item->lots->isNotEmpty())
                                            <div class="text-xs text-base-content/60">Lotes: {{ $item->lots->map(fn ($allocation) => $allocation->lot?->lot_number.' ('.number_format((float) $allocation->quantity, 3).')')->join(', ') }}</div>
                                        @endif
                                        @if ($item->delivery_instructions)
                                            <div class="mt-1 whitespace-pre-line text-xs">{{ $item->delivery_instructions }}</div>
                                        @endif
                                    </td>
                                    <td>{{ number_format($item->quantity, 3) }}</td>
                                    <td>${{ number_format($item->unit_price, 2) }}</td>
                                    <td>${{ number_format($item->line_total, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="panel">
            <div class="panel-body">
                <h2 class="text-sm font-semibold">Resumen</h2>
                <div class="mt-4 text-sm space-y-2">
                    <div class="flex justify-between"><span>Subtotal</span><span>${{ number_format($sale->subtotal, 2) }}</span></div>
                    <div class="flex justify-between"><span>Descuentos</span><span>${{ number_format($sale->discount_total, 2) }}</span></div>
                    <div class="flex justify-between"><span>Impuestos</span><span>${{ number_format($sale->tax_total, 2) }}</span></div>
                    <div class="flex justify-between font-semibold"><span>Total</span><span>${{ number_format($sale->total, 2) }}</span></div>
                    <div class="flex justify-between"><span>Pagado</span><span>${{ number_format($sale->receivablePaidTotal(), 2) }}</span></div>
                    @if ((float) $sale->return_credit_total > 0)
                        <div class="flex justify-between"><span>Abono a la deuda por devolución</span><span>${{ number_format($sale->return_credit_total, 2) }}</span></div>
                    @endif
                    <div class="flex justify-between"><span>Saldo</span><span>${{ number_format($sale->outstandingAmount(), 2) }}</span></div>
                    <div class="flex justify-between"><span>Cambio</span><span>${{ number_format($sale->change_total, 2) }}</span></div>
                </div>
                <div class="mt-4">
                    @if ($sale->medicalOrder)
                        <div class="rounded-2xl border border-primary/20 bg-primary/5 p-3 text-sm">
                            <p class="font-semibold">Orden medica vinculada</p>
                            <p class="text-base-content/70">Orden #{{ $sale->medicalOrder->id }} del paciente {{ $sale->customer?->name ?? 'N/A' }}</p>
                            <a href="{{ route('optometry.orders.show', $sale->medicalOrder) }}" class="btn btn-outline btn-xs mt-2">Ver orden</a>
                        </div>
                    @endif

                    <div class="mt-4">
                        @php
                            $creditGranted = $sale->payments->where('method', \App\Models\Payment::METHOD_CREDIT)->sum('amount');
                            $collectedPayments = $sale->payments->where('method', '!=', \App\Models\Payment::METHOD_CREDIT)->whereNull('voided_at');
                        @endphp
                        @if ($creditGranted > 0)
                            <div class="mb-3 flex justify-between text-sm">
                                <span>Crédito otorgado</span>
                                <span>${{ number_format($creditGranted, 2) }}</span>
                            </div>
                        @endif
                        <h3 class="text-xs font-semibold uppercase text-base-content/60">Pagos</h3>
                        <ul class="mt-2 text-sm space-y-1">
                            @forelse ($collectedPayments as $payment)
                                <li class="flex justify-between">
                                    <span>{{ \App\Models\Payment::methodLabel($payment->method) }}</span>
                                    <span>${{ number_format($payment->amount, 2) }}</span>
                                </li>
                            @empty
                                <li class="text-base-content/60">Sin pagos registrados.</li>
                            @endforelse
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
