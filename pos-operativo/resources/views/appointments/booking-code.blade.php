<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>QR para apartar cupo · {{ $company->name }}</title>
    <style>
        body { margin: 0; color: #17252b; background: #eef3f4; font: 1rem/1.5 system-ui, sans-serif; }
        main { box-sizing: border-box; width: calc(100% - 2rem); max-width: 36rem; margin: 2rem auto; padding: clamp(1.25rem, 5vw, 2rem); background: white; border-radius: 1rem; text-align: center; }
        img { display: block; width: min(100%, 21rem); margin: 1rem auto; }
        .booking-url { overflow-wrap: anywhere; }
        .booking-status { padding: .625rem 1rem; border-radius: .625rem; color: #154d43; background: #edf5f2; }
        .actions { display: flex; flex-wrap: wrap; gap: .625rem; justify-content: center; margin-top: 1.5rem; padding-top: 1.25rem; border-top: 1px solid #e0e9e7; }
        .action { box-sizing: border-box; display: inline-flex; align-items: center; justify-content: center; min-height: 2.75rem; padding: .625rem 1rem; border: 1px solid transparent; border-radius: .625rem; font: inherit; font-size: .875rem; font-weight: 600; text-decoration: none; cursor: pointer; }
        .action--primary { color: #fff; background: #154d43; }
        .action--primary:hover { background: #103b33; }
        .action--secondary { color: #154d43; background: #fff; border-color: #bdcfca; }
        .action--secondary:hover { background: #edf5f2; border-color: #829f96; }
        .action--back { color: #38524d; background: transparent; }
        .action--back:hover { color: #154d43; background: #edf5f2; }
        .action:focus-visible { outline: 2px solid #154d43; outline-offset: 3px; }
        @media (max-width: 36rem) {
            .actions { flex-direction: column; }
            .action { width: 100%; }
        }
        @media print { body { background: white; } main { width: 100%; margin: 0 auto; } .actions, .booking-status { display: none; } }
    </style>
</head>
<body>
<main>
    <h1>Aparta tu cupo en {{ $company->name }}</h1>
    @if(session('booking_code_status'))
        <p class="booking-status" role="status">{{ session('booking_code_status') }}</p>
    @endif
    @if($code)
        <p>Escanea el código para elegir peluquero, fecha y hora.</p>
        <img src="data:image/svg+xml;base64,{{ base64_encode($code->svg) }}" alt="Código QR para apartar cupo">
        <p class="booking-url">{{ $code->url }}</p>
    @elseif($ready)
        <p>Genera el código para compartirlo con tus clientes.</p>
    @else
        <p>Activa la tienda y registra su dominio en Administración para habilitar el QR.</p>
    @endif
    <div class="actions">
        @if($code)
            <button class="action action--primary" type="button" onclick="window.print()">Imprimir QR</button>
        @endif
        @if($ready)
            <form method="POST" action="{{ route('appointments.booking-code.store') }}">
                @csrf
                <button class="action {{ $code ? 'action--secondary' : 'action--primary' }}" type="submit">{{ $code ? 'Actualizar QR' : 'Generar QR' }}</button>
            </form>
        @endif
        <a class="action action--back" href="{{ route('appointments.index') }}">Volver a la agenda</a>
    </div>
</main>
</body>
</html>
