@extends('storefront.layouts.app')

@section('content')
    <section class="wrap" style="max-width: 48rem; padding-block: 3rem;">
        <div class="surface" style="padding: clamp(1.25rem, 5vw, 2.5rem);">
            <h1>Apartar cupo en {{ $company->name }}</h1>
            <p>Elige cómo quieres hacer la reserva. Luego selecciona los servicios y el peluquero para consultar el primer cupo disponible.</p>
            <div style="display: flex; flex-wrap: wrap; gap: .75rem; margin-top: 1.5rem;">
                <a class="action" href="{{ route('shop.appointments', ['qr' => $token]) }}">Registrarme o iniciar sesión</a>
                <a class="action action--soft" href="{{ route('shop.appointments', ['qr' => $token, 'guest' => 1]) }}">Continuar sin registrarme</a>
            </div>
        </div>
    </section>
@endsection
