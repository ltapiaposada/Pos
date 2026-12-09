@extends('layouts.admin')

@section('title', 'Reporte de cortes')

@section('content')
    @php
        $totalCuts = $rows->sum('cuts');
        $totalUnbilled = $rows->sum('unbilled');
        $totalBilled = $rows->sum('billed_total');
        $currency = $rows->first()?->currency ?? 'COP';
        $maxCuts = max(1, (int) $rows->max('cuts'));
    @endphp

    <style>
        .barber-report { --barber-accent: #3178ff; --barber-success: #18a673; }
        .barber-report__hero { position: relative; overflow: hidden; border: 1px solid var(--bs-border-color); border-radius: 22px; padding: 28px; background: linear-gradient(120deg, rgba(49,120,255,.16), rgba(24,166,115,.08)); }
        .barber-report__hero::after { content: ''; position: absolute; width: 270px; height: 270px; right: -80px; top: -130px; border: 38px solid rgba(49,120,255,.10); border-radius: 999px; pointer-events: none; }
        .barber-report__eyebrow { margin-bottom: 8px; color: var(--barber-accent); font-size: 11px; font-weight: 800; letter-spacing: .09em; text-transform: uppercase; }
        .barber-report__title { margin: 0; font-size: clamp(24px, 3vw, 32px); font-weight: 750; letter-spacing: -.035em; }
        .barber-report__description { max-width: 680px; margin: 8px 0 0; color: var(--bs-secondary-color); line-height: 1.55; }
        .barber-report__filter { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; align-items: end; margin-top: 22px; padding: 16px; border: 1px solid var(--bs-border-color); border-radius: 16px; background: rgba(255,255,255,.035); }
        .barber-report__filter label { display: grid; gap: 6px; min-width: 0; color: var(--bs-secondary-color); font-size: 12px; font-weight: 700; letter-spacing: .035em; text-transform: uppercase; }
        .barber-report__filter .input, .barber-report__filter .select { min-height: 42px; text-transform: none; letter-spacing: normal; font-weight: 400; }
        .barber-report__filter .btn { min-height: 42px; }
        .barber-report__summary { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 16px; margin-top: 20px; }
        .barber-report__metric { display: flex; align-items: center; gap: 14px; min-width: 0; padding: 19px; border: 1px solid var(--bs-border-color); border-radius: 18px; background: var(--bs-body-bg); }
        .barber-report__metric-icon { display: grid; flex: 0 0 44px; width: 44px; height: 44px; place-items: center; border-radius: 14px; background: rgba(49,120,255,.14); color: var(--barber-accent); font-size: 18px; }
        .barber-report__metric-icon--warning { background: rgba(234,143,0,.15); color: #dc8a00; }
        .barber-report__metric-icon--success { background: rgba(24,166,115,.15); color: var(--barber-success); }
        .barber-report__metric-label { color: var(--bs-secondary-color); font-size: 12px; font-weight: 700; }
        .barber-report__metric-value { overflow: hidden; margin-top: 2px; font-size: clamp(21px, 2.4vw, 28px); font-weight: 750; line-height: 1.15; text-overflow: ellipsis; white-space: nowrap; }
        .barber-report__board { margin-top: 20px; overflow: hidden; border: 1px solid var(--bs-border-color); border-radius: 18px; background: var(--bs-body-bg); }
        .barber-report__board-head { display: flex; align-items: center; justify-content: space-between; gap: 16px; padding: 20px 22px; border-bottom: 1px solid var(--bs-border-color); }
        .barber-report__board-title { margin: 0; font-size: 16px; font-weight: 750; }
        .barber-report__board-note { margin: 3px 0 0; color: var(--bs-secondary-color); font-size: 13px; }
        .barber-report__rank { display: inline-grid; width: 28px; height: 28px; place-items: center; border-radius: 9px; background: rgba(49,120,255,.12); color: var(--barber-accent); font-size: 12px; font-weight: 800; }
        .barber-report__name { display: flex; align-items: center; gap: 10px; font-weight: 700; }
        .barber-report__avatar { display: grid; width: 34px; height: 34px; place-items: center; border-radius: 50%; background: var(--bs-tertiary-bg); color: var(--bs-secondary-color); font-size: 12px; font-weight: 800; }
        .barber-report__cuts { min-width: 145px; }
        .barber-report__cuts-top { display: flex; justify-content: space-between; gap: 10px; font-size: 12px; }
        .barber-report__progress { height: 7px; margin-top: 7px; overflow: hidden; border-radius: 999px; background: var(--bs-tertiary-bg); }
        .barber-report__progress > span { display: block; height: 100%; border-radius: inherit; background: linear-gradient(90deg, var(--barber-accent), #69a3ff); }
        .barber-report__empty { display: grid; min-height: 250px; place-items: center; padding: 34px; color: var(--bs-secondary-color); text-align: center; }
        .barber-report__empty i { display: grid; width: 54px; height: 54px; place-items: center; margin: 0 auto 14px; border-radius: 18px; background: var(--bs-tertiary-bg); color: var(--barber-accent); font-size: 22px; }
        @media (max-width: 900px) { .barber-report__filter { grid-template-columns: repeat(2, minmax(0, 1fr)); } .barber-report__summary { grid-template-columns: 1fr; } }
        @media (max-width: 540px) { .barber-report__hero { padding: 20px; border-radius: 18px; } .barber-report__filter { grid-template-columns: 1fr; padding: 12px; } .barber-report__board-head { padding: 17px; } .barber-report__board .table { min-width: 680px; } }
    </style>

    <div class="barber-report">
        <section class="barber-report__hero">
            <div class="relative z-1 flex flex-wrap items-start justify-between gap-4">
                <div>
                    <p class="barber-report__eyebrow"><i class="fa-solid fa-scissors me-1"></i> Barbería</p>
                    <h1 class="barber-report__title">{{ $canViewAll ? 'Rendimiento de la barbería' : 'Mi rendimiento' }}</h1>
                    <p class="barber-report__description">Revisa los cortes atendidos y su facturación. Los datos se actualizan al marcar y facturar cada cita.</p>
                </div>
                <a href="{{ route('appointments.index') }}" class="btn btn-outline btn-sm"><i class="fa-regular fa-calendar"></i> Ver agenda</a>
            </div>

            <form method="GET" class="barber-report__filter">
                <label>Desde<input class="input input-bordered" type="date" name="from" value="{{ $from }}"></label>
                <label>Hasta<input class="input input-bordered" type="date" name="to" value="{{ $to }}"></label>
                @if($canViewAll)<label>Barbero<select class="select select-bordered" name="barber_id"><option value="">Todos los barberos</option>@foreach($barbers as $barber)<option value="{{ $barber->id }}" @selected((int) $barberId === $barber->id)>{{ $barber->name }}</option>@endforeach</select></label>@endif
                <button class="btn btn-primary"><i class="fa-solid fa-filter"></i> Actualizar reporte</button>
            </form>
        </section>

        <section class="barber-report__summary">
            <article class="barber-report__metric"><span class="barber-report__metric-icon"><i class="fa-solid fa-scissors"></i></span><div><p class="barber-report__metric-label">Cortes atendidos</p><p class="barber-report__metric-value">{{ number_format($totalCuts, 0, ',', '.') }}</p></div></article>
            <article class="barber-report__metric"><span class="barber-report__metric-icon barber-report__metric-icon--warning"><i class="fa-regular fa-file-lines"></i></span><div><p class="barber-report__metric-label">Pendientes de facturar</p><p class="barber-report__metric-value">{{ number_format($totalUnbilled, 0, ',', '.') }}</p></div></article>
            <article class="barber-report__metric"><span class="barber-report__metric-icon barber-report__metric-icon--success"><i class="fa-solid fa-arrow-trend-up"></i></span><div><p class="barber-report__metric-label">Facturado por cortes</p><p class="barber-report__metric-value">{{ $currency }} {{ number_format($totalBilled, 0, ',', '.') }}</p></div></article>
        </section>

        <section class="barber-report__board">
            <header class="barber-report__board-head"><div><h2 class="barber-report__board-title">Detalle por barbero</h2><p class="barber-report__board-note">Periodo: {{ \Carbon\Carbon::parse($from)->translatedFormat('d M Y') }} — {{ \Carbon\Carbon::parse($to)->translatedFormat('d M Y') }}</p></div><span class="badge badge-outline">{{ $rows->count() }} {{ $rows->count() === 1 ? 'barbero' : 'barberos' }}</span></header>
            @if($rows->isNotEmpty())
                <div class="overflow-x-auto"><table class="table table-stack"><thead><tr><th>#</th><th>Barbero</th><th>Rendimiento</th><th class="text-right">Sin factura</th><th class="text-right">Facturado</th></tr></thead><tbody>@foreach($rows as $row)<tr><td><span class="barber-report__rank">{{ $loop->iteration }}</span></td><td><div class="barber-report__name"><span class="barber-report__avatar">{{ mb_strtoupper(mb_substr($row->barber?->name ?? '?', 0, 1)) }}</span>{{ $row->barber?->name ?? 'Barbero eliminado' }}</div></td><td><div class="barber-report__cuts"><div class="barber-report__cuts-top"><span>{{ $row->cuts }} {{ $row->cuts === 1 ? 'corte' : 'cortes' }}</span><span>{{ round(($row->cuts / $maxCuts) * 100) }}%</span></div><div class="barber-report__progress"><span style="width: {{ round(($row->cuts / $maxCuts) * 100) }}%"></span></div></div></td><td class="text-right">@if($row->unbilled)<span class="badge badge-warning badge-outline">{{ $row->unbilled }}</span>@else<span class="text-base-content/50">—</span>@endif</td><td class="text-right font-semibold">{{ $row->currency }} {{ number_format($row->billed_total, 0, ',', '.') }}</td></tr>@endforeach</tbody></table></div>
            @else
                <div class="barber-report__empty"><div><i class="fa-regular fa-calendar-xmark"></i><p class="mb-1 font-semibold text-base-content">Aún no hay cortes atendidos</p><p class="mb-0 text-sm">Cuando una cita asignada a un barbero se marque como atendida, aparecerá aquí.</p></div></div>
            @endif
        </section>
    </div>
@endsection
