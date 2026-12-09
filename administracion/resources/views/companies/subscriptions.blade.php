@extends('layouts.admin')
@section('content')
<style>.delete-icon{display:inline-grid;place-items:center;width:26px;height:26px;padding:0;border:0;border-radius:5px;background:transparent;color:var(--red);font-size:15px;cursor:pointer}.delete-icon:hover,.delete-icon:focus-visible{background:#fff1f0;color:#8f1d16;outline:0}</style>
<p class="eyebrow">Paso 2 de 3 · {{ $company->name }}</p><h1>Plan y pago</h1><p>Elige el plan principal de POS y registra un único pago. Si activaste E-commerce, ya está incluido.</p>
<section class="panel">
    <h2>Planes agregados</h2>
    @if ($company->subscriptions->isEmpty())
        <p class="sub">Aún no hay planes.</p>
    @else
        <table>
            <thead><tr><th>Aplicación</th><th>Plan</th><th>Vigencia</th><th>Pago</th><th></th></tr></thead>
            <tbody>
                @foreach ($company->subscriptions as $subscription)
                    <tr>
                        <td>{{ $subscription->service?->name }}</td>
                        <td>{{ $subscription->plan?->name ?: 'Sin plan' }}</td>
                        <td>{{ $subscription->starts_at?->format('d/m/Y') }}{{ $subscription->ends_at ? ' - '.$subscription->ends_at->format('d/m/Y') : '' }}</td>
                        <td><span class="badge {{ $subscription->payment_status === 'paid' ? '' : 'pending' }}">{{ \App\Support\SpanishLabel::paymentStatus($subscription->payment_status) }}</span></td>
                        <td style="display:flex;gap:8px">
                            @if ($subscription->payment_status !== 'paid')
                                <a class="button" href="{{ route('companies.payments', ['company' => $company, 'subscription_id' => $subscription->id]) }}">Registrar pago</a>
                            @endif
                            <form method="post" action="{{ route('companies.subscriptions.destroy', [$company, $subscription]) }}" onsubmit="return confirm('¿Eliminar este plan y los cobros asociados?')">
                                @csrf
                                @method('DELETE')
                                <button class="delete-icon" type="submit" aria-label="Eliminar plan" title="Eliminar plan">&#128465;</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        @if (! $canContinueToProvisioning)
            <p class="sub" style="margin-top:14px">Registra el pago de un único plan principal para habilitar “Continuar al paso 3”. Elimina los planes que hayas agregado por error.</p>
        @endif
    @endif
</section>
<section class="panel"><h2>Agregar plan</h2><form method="post" action="{{ route('companies.subscriptions.store',$company) }}">@csrf<div class="form-grid"><div class="wide"><label>Plan principal</label><select name="plan_id" required>@foreach($plans as $plan)<option value="{{ $plan->id }}">{{ $plan->name }}</option>@endforeach</select><small>El tipo de negocio, el valor y la vigencia se determinan automáticamente a partir del plan.</small></div><div><label>Inicio</label><input type="date" name="starts_at" value="{{ now()->format('Y-m-d') }}" required></div><input type="hidden" name="status" value="active"></div><div style="margin-top:20px;display:flex;gap:8px"><a class="button light" href="{{ route('companies.applications',$company) }}">Volver</a><button class="button">Guardar plan y registrar pago</button>@if($canContinueToProvisioning)<a class="button green" href="{{ route('companies.provisioning',$company) }}">Continuar al paso 3</a>@endif</div></form>@if($canContinueToProvisioning)<p class="sub" style="margin-top:14px">Ya hay un plan principal pagado. No necesitas agregar otro para continuar.</p>@endif</section>
@endsection
