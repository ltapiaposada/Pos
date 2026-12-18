@extends('layouts.admin')

@section('title', $supportsStars ? 'Fidelización' : 'Referidos')

@section('content')
    @php
        $rewardLabels = \App\Models\LoyaltyReward::statusLabels();
        $sourceLabels = \App\Models\LoyaltyReward::sourceLabels();
        $referralLabels = \App\Models\CustomerReferral::statusLabels();
        $badge = fn (string $status) => match ($status) {
            'available', 'completed' => 'badge-success',
            'pending' => 'badge-info',
            'redeemed' => 'badge-neutral',
            default => 'badge-ghost',
        };
        $tabs = array_filter([
            'clientes' => $supportsStars ? 'Clientes y estrellas' : null,
            'premios' => 'Premios',
            'referidos' => 'Referidos',
        ]);
        if (! array_key_exists($tab, $tabs)) {
            $tab = array_key_first($tabs);
        }
    @endphp

    <div class="page-header">
        <div class="page-header-row">
            <div>
                <h1 class="page-title">{{ $supportsStars ? 'Fidelización' : 'Referidos' }}</h1>
                <p class="page-subtitle">
                    {{ $supportsStars ? 'Estrellas por cada servicio, premios y programa de referidos.' : 'Premia a los clientes que te recomiendan.' }}
                </p>
            </div>
            <div class="page-actions">
                <a href="{{ route('loyalty.settings.edit') }}" class="btn btn-outline btn-sm"><i class="fa-solid fa-gear"></i> Configurar</a>
            </div>
        </div>
    </div>

    @if ($errors->any())
        <div class="mt-4 alert alert-error"><i class="fa-solid fa-circle-exclamation"></i><span>{{ $errors->first() }}</span></div>
    @endif

    @if (($supportsStars && ! $settings->stars_enabled) || ! $settings->referrals_enabled)
        <div class="mt-4 alert alert-info">
            <i class="fa-solid fa-circle-info"></i>
            <span>
                @if ($supportsStars && ! $settings->stars_enabled)
                    Las estrellas están desactivadas.
                @endif
                @if (! $settings->referrals_enabled)
                    Los referidos están desactivados.
                @endif
                Actívalos en <a class="link" href="{{ route('loyalty.settings.edit') }}">Configurar</a>.
            </span>
        </div>
    @endif

    <div class="mt-6 kpi-grid">
        @if ($supportsStars)
            <div class="kpi-card">
                <div class="kpi-label">Estrellas vigentes</div>
                <div class="kpi-value">{{ $stats['stars'] }}</div>
            </div>
        @endif
        <div class="kpi-card">
            <div class="kpi-label">Premios disponibles</div>
            <div class="kpi-value">{{ $stats['rewards'] }}</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-label">Premios canjeados</div>
            <div class="kpi-value">{{ $stats['redeemed'] }}</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-label">Referidos pendientes</div>
            <div class="kpi-value">{{ $stats['pending_referrals'] }}</div>
        </div>
    </div>

    <nav class="mt-6 flex flex-wrap gap-2" aria-label="Secciones de fidelización">
        @foreach ($tabs as $key => $label)
            <a href="{{ route('loyalty.index', ['tab' => $key]) }}" class="btn btn-sm {{ $tab === $key ? 'btn-primary' : 'btn-outline' }}" @if ($tab === $key) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>

    @if ($tab === 'clientes')
        <section class="mt-4 panel">
            <div class="panel-body">
                <form method="GET" class="join mb-4">
                    <input type="hidden" name="tab" value="clientes">
                    <input name="q" value="{{ $search }}" placeholder="Buscar cliente o documento" class="input input-bordered input-sm join-item">
                    <button class="btn btn-outline btn-sm join-item">Buscar</button>
                </form>
                <p class="mb-3 text-sm text-base-content/60">
                    Cada {{ $settings->stars_required }} estrellas el cliente gana: <strong>{{ $settings->star_reward_title }}</strong>.
                </p>
                <div class="overflow-x-auto">
                    <table class="table">
                        <thead><tr><th>Cliente</th><th>Estrellas</th><th>Premios disponibles</th><th></th></tr></thead>
                        <tbody>
                            @forelse ($customers as $customer)
                                <tr>
                                    <td><span class="font-medium">{{ $customer->name }}</span><br><span class="text-xs text-base-content/60">{{ $customer->document ?: 'Sin ID' }}</span></td>
                                    <td>
                                        <span class="whitespace-nowrap text-warning">@for ($i = 0; $i < min($customer->available_stars, $settings->stars_required); $i++)<i class="fa-solid fa-star"></i>@endfor</span>
                                        <span class="ml-1 text-sm">{{ $customer->available_stars }}/{{ $settings->stars_required }}</span>
                                    </td>
                                    <td>{{ $customer->usable_rewards }}</td>
                                    <td class="text-right"><a class="btn btn-ghost btn-xs" href="{{ route('loyalty.customers.show', $customer) }}">Ver detalle</a></td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-base-content/60">Aún no hay clientes con estrellas. Se suman solas al cobrar servicios en el punto de venta.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="mt-4">{{ $customers->links() }}</div>
            </div>
        </section>
    @endif

    @if ($tab === 'premios')
        <section class="mt-4 panel">
            <div class="panel-body">
                <form method="GET" class="join mb-4">
                    <input type="hidden" name="tab" value="premios">
                    <select name="estado" class="select select-bordered select-sm join-item">
                        <option value="">Todos</option>
                        @foreach ($rewardLabels as $value => $label)
                            <option value="{{ $value }}" @selected($rewardStatus === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <button class="btn btn-outline btn-sm join-item">Filtrar</button>
                </form>
                <div class="overflow-x-auto">
                    <table class="table">
                        <thead><tr><th>Código</th><th>Cliente</th><th>Premio</th><th>Origen</th><th>Vence</th><th>Estado</th><th></th></tr></thead>
                        <tbody>
                            @forelse ($rewards as $reward)
                                @php $status = $reward->displayStatus(); @endphp
                                <tr>
                                    <td class="font-mono text-sm">{{ $reward->code }}</td>
                                    <td><a class="link" href="{{ route('loyalty.customers.show', $reward->customer_id) }}">{{ $reward->customer?->name }}</a></td>
                                    <td>{{ $reward->title }}</td>
                                    <td>{{ $sourceLabels[$reward->source] ?? $reward->source }}</td>
                                    <td>{{ $reward->expires_at?->format('Y-m-d') ?? 'Sin vencimiento' }}</td>
                                    <td>
                                        <span class="badge {{ $badge($status) }}">{{ $rewardLabels[$status] ?? $status }}</span>
                                        @if ($reward->redeemedSale)
                                            <br><a class="text-xs link" href="{{ route('sales.show', $reward->redeemed_sale_id) }}">Venta #{{ $reward->redeemedSale->sale_number }}</a>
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
                                <tr><td colspan="7" class="text-center text-base-content/60">No hay premios.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <p class="mt-3 text-xs text-base-content/60">En el punto de venta el premio se aplica solo al elegir el cliente. Usa "Canjear" aquí únicamente para premios entregados fuera del POS.</p>
                <div class="mt-4">{{ $rewards->links() }}</div>
            </div>
        </section>
    @endif

    @if ($tab === 'referidos')
        @php
            $friendDays = $settings->referral_validity_days;
            $friendReward = app(\App\Services\LoyaltyService::class)->referredRewardTitle($settings);
            $friendsNeeded = max(1, (int) $settings->referrals_required);
            $referralState = function ($referral) use ($settings) {
                return match ($referral->displayStatus()) {
                    'pending' => ['Esperando su primera compra'.($referral->expires_at ? ' · hasta el '.$referral->expires_at->format('d/m/Y') : ''), 'badge-info'],
                    'completed' => $referral->referrer_reward_id
                        ? ['Ya compró · '.($referral->referrer?->name ? strtok($referral->referrer->name, ' ') : 'El cliente').' ganó: '.$settings->referrer_reward_title, 'badge-success']
                        : ['Ya compró · cuenta para el premio', 'badge-success'],
                    'expired' => ['Venció sin compra', 'badge-ghost'],
                    default => ['Anulado', 'badge-ghost'],
                };
            };
        @endphp

        <section class="mt-4 panel">
            <div class="panel-body">
                <p class="font-semibold">¿Cómo funciona?</p>
                <ol class="mt-3 grid gap-3 sm:grid-cols-3">
                    <li class="flex gap-3 rounded-xl border border-base-200 p-3">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-primary text-sm font-bold text-white">1</span>
                        <span class="text-sm">El cliente copia su <strong>enlace de invitación</strong> en la tienda (Mis estrellas) y se lo envía a sus amigos.</span>
                    </li>
                    <li class="flex gap-3 rounded-xl border border-base-200 p-3">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-primary text-sm font-bold text-white">2</span>
                        <span class="text-sm">El amigo se registra con ese enlace y queda marcado solo.@if ($friendReward) En su primera factura se le aplica: <strong>{{ $friendReward }}</strong>.@endif</span>
                    </li>
                    <li class="flex gap-3 rounded-xl border border-base-200 p-3">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-primary text-sm font-bold text-white">3</span>
                        <span class="text-sm">Cuando {{ $friendsNeeded === 1 ? '1 amigo pague' : $friendsNeeded.' amigos paguen' }} su primera compra{{ $friendDays ? ' (máximo '.$friendDays.' días después de registrarse)' : '' }}, el cliente gana: <strong>{{ $settings->referrer_reward_title }}</strong>.</span>
                    </li>
                </ol>
            </div>
        </section>

        <section class="mt-4 panel">
            <div class="border-b border-base-200/80 px-5 py-4 sm:px-6">
                <p class="font-semibold">Registrar un amigo a mano</p>
                <p class="mt-1 text-sm text-base-content/60">Úsalo si el amigo llega al local sin haberse registrado con el enlace.</p>
            </div>
            <div class="panel-body">
                <form method="POST" action="{{ route('loyalty.referrals.store') }}" class="grid gap-4 md:grid-cols-2">
                    @csrf
                    <div class="md:col-span-2">
                        <label class="field-label" for="referrer">¿Qué cliente lo recomendó?</label>
                        <select id="referrer" name="referrer_customer_id" class="select select-bordered w-full" required>
                            <option value="">Elige el cliente…</option>
                            @foreach ($customerOptions as $option)
                                <option value="{{ $option->id }}" @selected((int) old('referrer_customer_id') === $option->id)>{{ $option->name }}{{ $option->document ? ' · '.$option->document : '' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="field-label" for="referred_name">Nombre del amigo</label>
                        <input id="referred_name" name="referred_name" value="{{ old('referred_name') }}" class="input input-bordered w-full" placeholder="Ej: Pedro Pérez" required>
                    </div>
                    <div>
                        <label class="field-label" for="referred_phone">Celular del amigo</label>
                        <input id="referred_phone" name="referred_phone" value="{{ old('referred_phone') }}" class="input input-bordered w-full" inputmode="tel" placeholder="Ej: 3001234567">
                    </div>
                    <div>
                        <label class="field-label" for="referred_document">Cédula del amigo <span class="font-normal text-base-content/50">(opcional)</span></label>
                        <input id="referred_document" name="referred_document" value="{{ old('referred_document') }}" class="input input-bordered w-full">
                    </div>
                    <div class="flex items-end">
                        <button class="btn btn-primary w-full" @disabled(! $settings->referrals_enabled)>Registrar amigo</button>
                    </div>
                </form>
                <p class="mt-3 text-xs text-base-content/60">No necesitas crearlo antes en Contactos: se crea solo. Si ya existe un contacto con ese celular o cédula, se usa ese.</p>
            </div>
        </section>

        <section class="mt-4 panel">
            <div class="border-b border-base-200/80 px-5 py-4 sm:px-6">
                <p class="font-semibold">Recomendaciones registradas</p>
            </div>
            <div class="panel-body">
                <div class="grid gap-2">
                    @forelse ($referrals as $referral)
                        @php [$stateText, $stateBadge] = $referralState($referral); @endphp
                        <div class="flex flex-col gap-2 rounded-xl border border-base-200 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <p class="text-sm"><strong>{{ $referral->referrer?->name }}</strong> recomendó a <strong>{{ $referral->referred?->name }}</strong></p>
                                <p class="text-xs text-base-content/60">Registrado el {{ $referral->created_at->format('d/m/Y') }}</p>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="badge {{ $stateBadge }} h-auto py-1 text-left">{{ $stateText }}</span>
                                @if ($referral->displayStatus() === 'pending')
                                    <form method="POST" action="{{ route('loyalty.referrals.cancel', $referral) }}" onsubmit="return confirm('¿Anular esta recomendación?')">@csrf<button class="btn btn-ghost btn-xs">Anular</button></form>
                                @endif
                            </div>
                        </div>
                    @empty
                        <p class="text-center text-sm text-base-content/60">Todavía no hay recomendaciones. Registra la primera arriba.</p>
                    @endforelse
                </div>
                <div class="mt-4">{{ $referrals->links() }}</div>
            </div>
        </section>
    @endif
@endsection
