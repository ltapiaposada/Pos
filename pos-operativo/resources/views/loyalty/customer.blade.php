@extends('layouts.admin')

@section('title', 'Fidelización · '.$customer->name)

@section('content')
    @php
        $rewardLabels = \App\Models\LoyaltyReward::statusLabels();
        $sourceLabels = \App\Models\LoyaltyReward::sourceLabels();
        $referralLabels = \App\Models\CustomerReferral::statusLabels();
    @endphp

    <div class="page-header">
        <div class="page-header-row">
            <div>
                <h1 class="page-title">{{ $customer->name }}</h1>
                <p class="page-subtitle">{{ $customer->document ?: 'Sin identificación' }}{{ $customer->phone ? ' · '.$customer->phone : '' }}</p>
            </div>
            <div class="page-actions"><a class="btn btn-outline btn-sm" href="{{ route('loyalty.index') }}"><i class="fa-solid fa-arrow-left"></i> Volver</a></div>
        </div>
    </div>

    @if ($errors->any())
        <div class="mt-4 alert alert-error"><i class="fa-solid fa-circle-exclamation"></i><span>{{ $errors->first() }}</span></div>
    @endif

    <div class="mt-6 kpi-grid">
        @if ($supportsStars)
            <div class="kpi-card">
                <div class="kpi-label">Estrellas vigentes</div>
                <div class="kpi-value">{{ $summary['stars'] }}/{{ $summary['stars_required'] }}</div>
                @if ($summary['next_star_expiry'])
                    <p class="mt-1 text-xs text-base-content/60">La próxima vence el {{ $summary['next_star_expiry'] }}</p>
                @endif
            </div>
        @endif
        <div class="kpi-card">
            <div class="kpi-label">Premios disponibles</div>
            <div class="kpi-value">{{ count($summary['rewards']) }}</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-label">Referido por</div>
            <div class="kpi-value text-base">{{ $referredBy?->referrer?->name ?? '—' }}</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-label">Clientes que ha referido</div>
            <div class="kpi-value">{{ $referrals->count() }}</div>
        </div>
    </div>

    <section class="mt-6 panel">
        <div class="border-b border-base-200/80 px-5 py-4 sm:px-6"><p class="font-semibold">Premios</p></div>
        <div class="panel-body overflow-x-auto">
            <table class="table">
                <thead><tr><th>Código</th><th>Premio</th><th>Origen</th><th>Vence</th><th>Estado</th><th></th></tr></thead>
                <tbody>
                    @forelse ($rewards as $reward)
                        @php($status = $reward->displayStatus())
                        <tr>
                            <td class="font-mono text-sm">{{ $reward->code }}</td>
                            <td>{{ $reward->title }}</td>
                            <td>{{ $sourceLabels[$reward->source] ?? $reward->source }}</td>
                            <td>{{ $reward->expires_at?->format('Y-m-d') ?? 'Sin vencimiento' }}</td>
                            <td>
                                {{ $rewardLabels[$status] ?? $status }}
                                @if ($reward->redeemedSale)
                                    · <a class="link" href="{{ route('sales.show', $reward->redeemed_sale_id) }}">Venta #{{ $reward->redeemedSale->sale_number }}</a>
                                @elseif ($reward->redeemed_at)
                                    · {{ $reward->redeemed_at->format('Y-m-d') }}
                                @endif
                            </td>
                            <td class="text-right whitespace-nowrap">
                                @if ($status === 'available')
                                    <form method="POST" action="{{ route('loyalty.rewards.redeem', $reward) }}" class="inline" onsubmit="return confirm('¿Marcar el premio {{ $reward->code }} como canjeado?')">@csrf<button class="btn btn-primary btn-xs">Canjear</button></form>
                                    <form method="POST" action="{{ route('loyalty.rewards.cancel', $reward) }}" class="inline" onsubmit="return confirm('¿Anular el premio {{ $reward->code }}?')">@csrf<button class="btn btn-ghost btn-xs">Anular</button></form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-base-content/60">Este cliente aún no tiene premios.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    @if ($supportsStars)
        <section class="mt-6 panel">
            <div class="border-b border-base-200/80 px-5 py-4 sm:px-6"><p class="font-semibold">Historial de estrellas</p></div>
            <div class="panel-body overflow-x-auto">
                <table class="table">
                    <thead><tr><th>Fecha</th><th>Servicio</th><th>Venta</th><th>Vence</th><th>Estado</th></tr></thead>
                    <tbody>
                        @forelse ($stars as $star)
                            <tr>
                                <td>{{ $star->earned_at->format('Y-m-d') }}</td>
                                <td>{{ $star->product?->name ?? '—' }}</td>
                                <td>@if ($star->sale)<a class="link" href="{{ route('sales.show', $star->sale_id) }}">#{{ $star->sale->sale_number }}</a>@else — @endif</td>
                                <td>{{ $star->expires_at?->format('Y-m-d') ?? 'Sin vencimiento' }}</td>
                                <td>
                                    @if ($star->revoked_at)
                                        Retirada por devolución
                                    @elseif ($star->loyalty_reward_id)
                                        Usada en premio {{ $star->reward?->code }}
                                    @elseif ($star->isExpired())
                                        Vencida
                                    @else
                                        <span class="text-warning"><i class="fa-solid fa-star"></i></span> Vigente
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-base-content/60">Sin estrellas todavía.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    <section class="mt-6 panel">
        <div class="border-b border-base-200/80 px-5 py-4 sm:px-6"><p class="font-semibold">Clientes referidos</p></div>
        <div class="panel-body overflow-x-auto">
            <table class="table">
                <thead><tr><th>Cliente</th><th>Registrado</th><th>Plazo</th><th>Estado</th></tr></thead>
                <tbody>
                    @forelse ($referrals as $referral)
                        @php($status = $referral->displayStatus())
                        <tr>
                            <td>{{ $referral->referred?->name }}</td>
                            <td>{{ $referral->created_at->format('Y-m-d') }}</td>
                            <td>{{ $referral->expires_at?->format('Y-m-d') ?? 'Sin vencimiento' }}</td>
                            <td>{{ $referralLabels[$status] ?? $status }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-base-content/60">Aún no ha referido clientes.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
