@extends('storefront.layouts.app')

@push('styles')
.loyalty-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:18px;margin-top:22px}.loyalty-card h2{margin:0 0 6px;font-size:20px}.loyalty-card p{margin:6px 0 0;color:var(--soft);font-size:14px;line-height:1.55}.loyalty-stars{display:flex;flex-wrap:wrap;gap:6px;margin:16px 0 8px}.loyalty-star{width:34px;height:34px;color:var(--line)}.loyalty-star--on{color:#d4a017}.loyalty-progress{font-size:28px;font-weight:800;font-family:Fraunces,Georgia,serif}.loyalty-progress small{font-size:14px;font-weight:600;color:var(--soft);font-family:Inter,system-ui,sans-serif}.loyalty-rules{margin:14px 0 0;padding:0;list-style:none;display:grid;gap:8px;font-size:14px}.loyalty-rules li{display:flex;gap:8px}.loyalty-rules li:before{content:'✓';color:var(--forest);font-weight:800}.loyalty-list{display:grid;gap:10px;margin-top:14px}.loyalty-item{display:flex;align-items:center;justify-content:space-between;gap:14px}.loyalty-item__title{font-weight:700}.loyalty-item__meta{margin-top:3px;color:var(--soft);font-size:13px;white-space:nowrap}.loyalty-item .loyalty-status{white-space:normal;text-align:center;max-width:150px}.loyalty-code{font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:13px;letter-spacing:.04em}.loyalty-status{border-radius:99px;padding:5px 10px;font-size:11px;font-weight:700;white-space:nowrap;background:var(--slate-tint,#e4e8ed);color:var(--slate,#3c4a59)}.loyalty-status--available,.loyalty-status--completed{background:var(--forest-tint);color:var(--forest-dark)}.loyalty-status--pending{background:#f1e7d2;color:#6b4e12}.loyalty-invite{margin:16px 0 12px;display:grid;gap:8px}.loyalty-invite label{font-size:13px;font-weight:700}.loyalty-invite__row{display:flex;gap:8px}.loyalty-invite__row .input{flex:1;min-width:0;font-size:13px}.loyalty-invite__share{font-size:13px;font-weight:700;color:var(--forest)}.loyalty-highlight{margin-top:16px;padding:14px 16px;border-radius:10px;background:var(--forest-tint);color:var(--forest-dark);font-weight:700}body[data-shop-mode=dark] .loyalty-status--available,body[data-shop-mode=dark] .loyalty-status--completed,body[data-shop-mode=dark] .loyalty-highlight{background:var(--forest-tint);color:var(--forest)}body[data-shop-mode=dark] .loyalty-status--pending{background:#4a3d22;color:#f3dfae}body[data-shop-mode=dark] .loyalty-star{color:#3a4550}body[data-shop-mode=dark] .loyalty-star--on{color:#e8bf5a}@media(max-width:640px){.loyalty-item{align-items:flex-start;flex-direction:column}}
@endpush

@php
    $stars = $program['stars'] ?? null;
    $referrals = $program['referrals'] ?? null;
    $required = (int) ($stars['required'] ?? 0);
    $current = (int) ($account['stars'] ?? 0);
    $rewards = collect($account['rewards'] ?? []);
    $available = $rewards->where('status', 'available');
    $history = $rewards->where('status', '!=', 'available');
    $allReferrals = collect($account['referrals'] ?? []);
    $isActiveReferral = fn ($referral) => $referral['status'] === 'pending' || ($referral['status'] === 'completed' && empty($referral['rewarded']));
    $activeReferrals = $allReferrals->filter($isActiveReferral);
    $pastReferrals = $allReferrals->reject($isActiveReferral);
    $rewardLabels = ['available' => 'Disponible', 'redeemed' => 'Canjeado', 'cancelled' => 'Anulado', 'expired' => 'Vencido'];
    $sourceLabels = ['stars' => 'Por tus estrellas', 'referrer' => 'Por recomendar', 'referred' => 'Bienvenida'];
    $referralLabels = ['pending' => 'Esperando su primera compra', 'completed' => 'Ya compró', 'cancelled' => 'Anulado', 'expired' => 'Venció el plazo'];
    $days = fn ($value) => $value ? $value.' '.((int) $value === 1 ? 'día' : 'días') : null;
    $starIcon = '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2.5l2.9 6.1 6.6.8-4.9 4.6 1.3 6.6L12 17.3l-5.9 3.3 1.3-6.6L2.5 9.4l6.6-.8z"/></svg>';
@endphp

@section('content')
<section class="shop-page">
    <header class="page-header">
        <div>
            <div class="eyebrow">{{ $customer ? 'Tu cuenta' : 'Beneficios' }}</div>
            <h1>{{ $stars ? 'Mis estrellas' : 'Mis premios' }}</h1>
            <p>{{ $stars ? 'Suma estrellas con cada servicio y cámbialas por premios.' : 'Recomienda a tus amigos y gana premios.' }}</p>
        </div>
        @unless($customer)
            <a class="action" href="{{ route('shop.login') }}">Ingresa para ver tus {{ $stars ? 'estrellas' : 'premios' }}</a>
        @endunless
    </header>

    @if($accountError)
        <div class="notice">{{ $accountError }}</div>
    @endif

    <div class="loyalty-grid">
        @if($stars)
            <section class="surface loyalty-card">
                <div class="eyebrow">Estrellas</div>
                <h2>Cada {{ $required }} {{ $required === 1 ? 'servicio' : 'servicios' }}, {{ \Illuminate\Support\Str::lower($stars['reward_title']) }}</h2>
                @if($customer && $account)
                    <div class="loyalty-stars" role="img" aria-label="{{ $current }} de {{ $required }} estrellas">
                        @for($i = 0; $i < $required; $i++)
                            <span class="loyalty-star {{ $i < min($current, $required) ? 'loyalty-star--on' : '' }}">{!! $starIcon !!}</span>
                        @endfor
                    </div>
                    <div class="loyalty-progress">{{ $current }}/{{ $required }} <small>estrellas</small></div>
                    @if($current < $required)
                        <p>Te {{ $required - $current === 1 ? 'falta 1 estrella' : 'faltan '.($required - $current).' estrellas' }} para ganar: <strong>{{ $stars['reward_title'] }}</strong>.</p>
                    @endif
                    @if(!empty($account['next_star_expiry']))
                        <p>Tu próxima estrella vence el {{ \Illuminate\Support\Carbon::parse($account['next_star_expiry'])->locale('es')->translatedFormat('d \\d\\e F \\d\\e Y') }}.</p>
                    @endif
                @endif
                <ul class="loyalty-rules">
                    <li>Ganas 1 estrella por cada servicio pagado{{ empty($stars['all_services']) && !empty($stars['services']) ? ': '.implode(', ', $stars['services']) : '' }}.</li>
                    <li>Al completar {{ $required }} estrellas recibes: {{ $stars['reward_title'] }}.</li>
                    @if($days($stars['stars_validity_days'] ?? null))<li>Cada estrella dura {{ $days($stars['stars_validity_days']) }}.</li>@endif
                    @if($days($stars['reward_validity_days'] ?? null))<li>El premio se puede usar durante {{ $days($stars['reward_validity_days']) }}.</li>@endif
                    <li>Las estrellas se suman solas al pagar en el local.</li>
                </ul>
            </section>
        @endif

        @if($referrals)
            @php
                $friendsNeeded = max(1, (int) ($referrals['referrals_required'] ?? 1));
                $invite = $account['referral'] ?? null;
                $inviteUrl = $invite ? route('shop.register', ['ref' => $invite['code']]) : null;
                $progress = (int) ($invite['progress'] ?? 0);
            @endphp
            <section class="surface loyalty-card">
                <div class="eyebrow">Referidos</div>
                <h2>Invita {{ $friendsNeeded === 1 ? 'a 1 amigo' : $friendsNeeded.' amigos' }} y gana {{ \Illuminate\Support\Str::lower($referrals['referrer_reward_title']) }}</h2>
                @if($customer && $account && $inviteUrl)
                    <div class="loyalty-invite">
                        <label for="invite-link">Tu enlace para invitar amigos</label>
                        <div class="loyalty-invite__row">
                            <input id="invite-link" class="input" value="{{ $inviteUrl }}" readonly onclick="this.select()">
                            <button type="button" class="action" data-copy-invite onclick="navigator.clipboard.writeText(document.getElementById('invite-link').value).then(()=>{this.textContent='¡Copiado!';setTimeout(()=>this.textContent='Copiar',2000)})">Copiar</button>
                        </div>
                        <a class="loyalty-invite__share" href="https://wa.me/?text={{ rawurlencode('Te invito a '.$company->name.'. Regístrate con mi enlace: '.$inviteUrl) }}" target="_blank" rel="noopener">Enviar por WhatsApp</a>
                    </div>
                    <div class="loyalty-progress">{{ $progress }}/{{ $friendsNeeded }} <small>para tu próximo premio</small></div>
                @endif
                <ul class="loyalty-rules">
                    <li>Comparte tu enlace. Tu amigo se registra con él y queda a tu nombre.</li>
                    @if(!empty($referrals['referred_reward_title']))<li>Tu amigo recibe en su primera compra: {{ $referrals['referred_reward_title'] }}.</li>@endif
                    <li>Cuando {{ $friendsNeeded === 1 ? 'tu amigo pague' : $friendsNeeded.' amigos paguen' }} su primera compra{{ $days($referrals['referral_validity_days'] ?? null) ? ' (dentro de '.$days($referrals['referral_validity_days']).' después de registrarse)' : '' }}, ganas: {{ $referrals['referrer_reward_title'] }}.</li>
                    @if($days($referrals['reward_validity_days'] ?? null))<li>Los premios se pueden usar durante {{ $days($referrals['reward_validity_days']) }}.</li>@endif
                </ul>
                @if($customer && $account)
                    <div class="loyalty-list">
                        @forelse($activeReferrals as $referral)
                            <article class="line-item loyalty-item">
                                <div><div class="loyalty-item__title">{{ $referral['name'] }}</div><div class="loyalty-item__meta">Se registró el {{ $referral['created_at'] }}</div></div>
                                @if($referral['status'] === 'completed')
                                    <span class="loyalty-status loyalty-status--completed">Cuenta para tu próximo premio</span>
                                @else
                                    <span class="loyalty-status loyalty-status--pending">{{ $referralLabels['pending'] }}</span>
                                @endif
                            </article>
                        @empty
                            <p class="note">{{ $allReferrals->isEmpty() ? 'Aún no has invitado a nadie.' : 'Ningún amigo pendiente. Comparte tu enlace para sumar el próximo premio.' }}</p>
                        @endforelse
                    </div>
                @endif
            </section>
        @endif
    </div>

    @if($customer && $account)
        <section class="surface" style="margin-top:22px">
            <h2>Premios disponibles</h2>
            <div class="loyalty-list">
                @forelse($available as $reward)
                    <article class="line-item loyalty-item">
                        <div>
                            <div class="loyalty-item__title">{{ $reward['title'] }}</div>
                            <div class="loyalty-item__meta">{{ $sourceLabels[$reward['source']] ?? '' }} · Código <span class="loyalty-code">{{ $reward['code'] }}</span>{{ $reward['expires_at'] ? ' · Vence el '.$reward['expires_at'] : '' }}</div>
                        </div>
                        <span class="loyalty-status loyalty-status--available">Disponible</span>
                    </article>
                @empty
                    <p class="note">Todavía no tienes premios disponibles.</p>
                @endforelse
            </div>
            @if($available->isNotEmpty())
                <div class="loyalty-highlight">Muestra este código o di tu nombre al pagar en el local para usar tu premio.</div>
            @endif
        </section>

        @if($pastReferrals->isNotEmpty())
            <section class="surface" style="margin-top:22px">
                <h2>Historial de referidos</h2>
                <div class="loyalty-list">
                    @foreach($pastReferrals as $referral)
                        <article class="line-item loyalty-item">
                            <div><div class="loyalty-item__title">{{ $referral['name'] }}</div><div class="loyalty-item__meta">Se registró el {{ $referral['created_at'] }}</div></div>
                            <span class="loyalty-status loyalty-status--{{ $referral['status'] === 'completed' ? 'rewarded' : $referral['status'] }}">{{ $referral['status'] === 'completed' ? 'Ya te dio un premio' : ($referralLabels[$referral['status']] ?? $referral['status']) }}</span>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif

        @if($history->isNotEmpty())
            <section class="surface" style="margin-top:22px">
                <h2>Historial de premios</h2>
                <div class="loyalty-list">
                    @foreach($history as $reward)
                        <article class="line-item loyalty-item">
                            <div>
                                <div class="loyalty-item__title">{{ $reward['title'] }}</div>
                                <div class="loyalty-item__meta">{{ $sourceLabels[$reward['source']] ?? '' }}{{ $reward['redeemed_at'] ? ' · Usado el '.$reward['redeemed_at'] : '' }}</div>
                            </div>
                            <span class="loyalty-status loyalty-status--{{ $reward['status'] }}">{{ $rewardLabels[$reward['status']] ?? $reward['status'] }}</span>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif
    @endif
</section>
@endsection
