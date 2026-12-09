@extends('layouts.admin')

@section('content')
    <div class="page-header">
        <div class="page-header-row">
            <div>
                <h1 class="page-title">Devolucion</h1>
                <p class="page-subtitle">Registra devoluciones con trazabilidad</p>
            </div>
        </div>
    </div>

    <form action="{{ route('returns.create') }}" method="GET" class="mt-6 panel">
        <div class="panel-body">
            <label for="return-sale-id" class="field-label">Venta</label>
            <div class="flex flex-wrap items-center gap-2">
                <input id="return-sale-id" type="number" name="sale_id" min="1" list="return-recent-sales"
                    value="{{ $saleId ?: '' }}" class="input input-bordered" placeholder="ID de la venta" required>
                <datalist id="return-recent-sales">
                    @foreach ($recentSales as $recentSale)
                        <option value="{{ $recentSale->id }}">Factura #{{ $recentSale->sale_number }} · {{ $recentSale->branch?->name }} · {{ $recentSale->sold_at?->format('d/m/Y') }}</option>
                    @endforeach
                </datalist>
                <button type="submit" class="btn btn-primary">Buscar venta</button>
            </div>
            @if ($saleId && ! $sale)
                <p role="alert" class="mt-2 text-error">No se encontró la venta en esta empresa.</p>
            @endif
        </div>
    </form>

    @if ($sale)
    <form action="{{ route('returns.store') }}" method="POST" class="mt-6 panel">
        @csrf
        <input type="hidden" name="sale_id" value="{{ $sale->id }}">
        <div class="panel-body">
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <p class="field-label">Venta seleccionada</p>
                    <p>Factura #{{ $sale->sale_number }}</p>
                    @error('sale_id')
                        <p class="text-xs text-error mt-1">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="field-label">Motivo</label>
                    <input name="reason" value="{{ old('reason') }}" class="input input-bordered w-full">
                </div>
                <div>
                    <label class="field-label" for="return-refund-method">Método para reintegrar dinero</label>
                    <select id="return-refund-method" name="refund_method" class="select select-bordered w-full">
                        <option value="cash" @selected(old('refund_method', 'cash') === 'cash')>Efectivo</option>
                        <option value="bank" @selected(old('refund_method') === 'bank')>Tarjeta, transferencia o banco</option>
                    </select>
                    @if ($sale->order_source === \App\Models\Sale::SOURCE_POS && $sale->outstandingAmount() > 0)
                        <p class="text-sm mt-1">Se descontará primero del saldo pendiente de ${{ number_format($sale->outstandingAmount(), 2) }}. El método se aplica si queda dinero por reintegrar.</p>
                    @endif
                    @error('cash_register')
                        <p role="alert" class="mt-1 text-sm text-error">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="mt-6">
                <h2 class="text-sm font-semibold">Items</h2>
                <div class="mt-3 space-y-2">
                        @foreach ($sale->items as $item)
                            @php
                                $returnedQty = (float) ($returnedByProduct->get($item->product_id) ?? 0);
                                $availableQty = max(0, (float) $item->quantity - $returnedQty);
                            @endphp
                            <div class="flex items-center gap-3">
                                <div class="flex-1 text-sm">
                                    <div>{{ $item->product_name }}</div>
                                    <div class="text-xs text-base-content/60">
                                        Vendido: {{ number_format((float) $item->quantity, 3) }} |
                                        Devuelto: {{ number_format($returnedQty, 3) }} |
                                        Disponible: {{ number_format($availableQty, 3) }}
                                    </div>
                                </div>
                                @if ($availableQty > 0)
                                    <input type="hidden" name="items[{{ $loop->index }}][product_id]" value="{{ $item->product_id }}">
                                @endif
                                <input
                                    type="number"
                                    step="0.001"
                                    min="0"
                                    max="{{ $availableQty }}"
                                    name="items[{{ $loop->index }}][quantity]"
                                    value="{{ old("items.{$loop->index}.quantity", 0) }}"
                                    class="input input-bordered input-sm w-24"
                                    @disabled($availableQty <= 0)
                                >
                            </div>
                        @endforeach
                </div>
                @error('items')
                    <p class="text-xs text-error mt-2">{{ $message }}</p>
                @enderror
            </div>

            <div class="mt-6 flex gap-2">
                <button class="btn btn-danger">Registrar devolucion</button>
                <a href="{{ route('dashboard') }}" class="btn btn-outline">Cancelar</a>
            </div>
        </div>
    </form>
    @endif
@endsection
