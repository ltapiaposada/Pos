@extends('layouts.admin')

@section('title', 'Agenda de citas')

@section('content')
    <div class="page-header">
        <div class="page-header-row">
            <div>
                <h1 class="page-title">Agenda de citas</h1>
                <p class="page-subtitle">Consulta y administra las reservas creadas desde el POS y la tienda virtual.</p>
            </div>
            <div class="page-actions">
                @if(\App\Support\CompanyContext::isPosService())
                    <a class="btn btn-outline btn-sm" href="{{ route('appointments.booking-code.show') }}"><i class="fa-solid fa-qrcode"></i> QR para apartar cupo</a>
                @endif
                <a href="{{ route('appointments.schedule.edit') }}" class="btn btn-outline btn-sm"><i class="fa-regular fa-clock"></i> Horarios disponibles</a>
                <a href="{{ route('appointments.create') }}" class="btn btn-primary btn-sm"><i class="fa-solid fa-plus"></i> Nueva cita</a>
            </div>
        </div>
    </div>

    <section class="mt-6 panel">
        <div class="panel-body">
            <form method="GET" class="appointment-filter">
                <label class="appointment-filter__field"><span>Fecha</span><input class="input input-bordered input-sm" type="date" name="date" value="{{ request('date') }}"></label>
                <label class="appointment-filter__field"><span>Estado</span><select class="select select-bordered select-sm" name="status"><option value="">Todos los estados</option>@foreach($statusOptions as $value => $label)<option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>@endforeach</select></label>
                <div class="appointment-filter__actions"><button class="btn btn-outline btn-sm"><i class="fa-solid fa-filter"></i> Filtrar</button>@if(request()->filled('date') || request()->filled('status'))<a href="{{ route('appointments.index') }}" class="btn btn-ghost btn-sm">Limpiar</a>@endif</div>
            </form>
        </div>

        <div class="appointment-results">
            <div class="space-y-3 md:hidden">
                @forelse($appointments as $appointment)
                    <article class="surface-muted rounded-2xl p-4"><div class="flex items-start justify-between gap-3"><div><p class="font-semibold">{{ $appointment->customerDisplayName() }}</p><p class="mt-1 text-sm text-base-content/60">{{ $appointment->serviceNames() }}</p></div><span class="badge badge-outline">{{ $statusOptions[$appointment->status] }}</span></div><div class="mt-3 grid grid-cols-2 gap-3 text-sm"><div><p class="text-xs text-base-content/50">Fecha y hora</p><p class="font-medium">{{ $appointment->scheduled_at->format('d/m/Y · H:i') }}</p></div><div><p class="text-xs text-base-content/50">Barbero</p><p class="font-medium">{{ $appointment->barber?->name ?? 'Sin asignar' }}</p></div></div><div class="mt-4 flex gap-2"><a class="btn btn-outline-primary btn-xs" href="{{ route('appointments.edit', $appointment) }}">Administrar cita</a>@if(! in_array($appointment->status, [\App\Models\Appointment::STATUS_CANCELLED, \App\Models\Appointment::STATUS_NO_SHOW], true))@if($appointment->sale_id)<a class="btn btn-success btn-xs" href="{{ route('sales.show', $appointment->sale_id) }}">Ver factura</a>@elseif($appointment->canBeInvoiced())<a class="btn btn-success btn-xs" href="#appointment-invoice-{{ $appointment->id }}">Facturar</a>@endif @endif</div></article>
                @empty
                    <div class="rounded-2xl border border-dashed border-base-300 bg-base-100 px-5 py-10 text-center"><i class="fa-regular fa-calendar-xmark text-2xl text-base-content/30"></i><p class="mt-3 font-medium">No hay citas para este filtro.</p><p class="mt-1 text-sm text-base-content/60">Cambia los filtros o crea una nueva cita.</p></div>
                @endforelse
            </div>
            <div class="hidden overflow-x-auto md:block"><table class="table"><thead><tr><th>Fecha y hora</th><th>Cliente</th><th>Servicio</th><th>Barbero</th><th>Origen</th><th>Estado</th><th>Venta</th><th class="text-right">Acciones</th></tr></thead><tbody>@forelse($appointments as $appointment)<tr><td><span class="font-medium">{{ $appointment->scheduled_at->format('d/m/Y') }}</span><br><span class="text-xs text-base-content/60">{{ $appointment->scheduled_at->format('H:i') }} · {{ $appointment->duration_minutes }} min</span></td><td class="font-medium">{{ $appointment->customerDisplayName() }}</td><td>{{ $appointment->serviceNames() }}</td><td>{{ $appointment->barber?->name ?? 'Sin asignar' }}</td><td><span class="badge badge-ghost">{{ match ($appointment->source) { 'ecommerce' => 'Tienda virtual', 'qr' => 'QR', default => 'POS' } }}</span></td><td><span class="badge badge-outline">{{ $statusOptions[$appointment->status] }}</span></td><td>{{ $appointment->sale ? '#'.$appointment->sale->sale_number : 'Sin facturar' }}</td><td class="text-right"><div class="inline-flex gap-2"><a class="btn btn-outline-primary btn-xs" href="{{ route('appointments.edit', $appointment) }}">Administrar</a>@if(! in_array($appointment->status, [\App\Models\Appointment::STATUS_CANCELLED, \App\Models\Appointment::STATUS_NO_SHOW], true))@if($appointment->sale_id)<a class="btn btn-success btn-xs" href="{{ route('sales.show', $appointment->sale_id) }}">Ver factura</a>@elseif($appointment->canBeInvoiced())<a class="btn btn-success btn-xs" href="#appointment-invoice-{{ $appointment->id }}">Facturar</a>@endif @endif</div></td></tr>@empty<tr><td colspan="8" class="py-10 text-center text-base-content/60">No hay citas para este filtro.</td></tr>@endforelse</tbody></table></div>
        </div>
    </section>

    <div class="mt-4">{{ $appointments->links() }}</div>
    @foreach($appointments as $appointment)
        @if(! $appointment->sale_id && ! in_array($appointment->status, [\App\Models\Appointment::STATUS_CANCELLED, \App\Models\Appointment::STATUS_NO_SHOW], true))
            @include('appointments._invoice_dialog')
        @endif
    @endforeach
@endsection
