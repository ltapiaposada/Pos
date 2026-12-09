@extends('storefront.layouts.app')

@push('styles')
    .qr-booking { max-width: 42rem; }
    .qr-booking__form { display: grid; gap: 16px; }
    .qr-booking__form > button { justify-self: start; }
    .qr-booking__services { border: 0; margin: 0; padding: 0; }
    .qr-booking__services legend { margin-bottom: 8px; font-weight: 700; }
    .qr-booking__option { display: flex; gap: 10px; align-items: center; padding: 10px; border-bottom: 1px solid var(--line); cursor: pointer; }
    .qr-booking__price { margin-left: auto; white-space: nowrap; }
    .qr-booking__confirm { width: min(420px, calc(100vw - 32px)); margin: auto; border-color: var(--line); color: var(--ink); }
    .qr-booking__confirm::backdrop { background: rgba(18, 30, 38, .5); }
    .qr-booking__actions { display: flex; flex-wrap: wrap; justify-content: flex-end; gap: 8px; margin-top: 20px; }
@endpush

@section('content')
    <section class="shop-page qr-booking">
        <header class="page-header">
            <div>
                <h1>Apartar cupo</h1>
                <p>Selecciona los servicios y el peluquero. Buscaremos el primer cupo libre con tiempo para atenderte.</p>
            </div>
        </header>

        <section class="surface">
            @if ($availabilityError)
                <p role="alert">{{ $availabilityError }}</p>
            @elseif ($services->isEmpty())
                <p>Aún no hay servicios disponibles para reservar.</p>
            @elseif (empty($slots))
                <p>No hay cupos disponibles para reservar en los próximos 30 días.</p>
            @else
                <form id="qr-booking-form" class="qr-booking__form" method="POST" action="{{ route('shop.appointments.store') }}" data-quote-url="{{ route('shop.appointments.quote') }}">
                    @csrf
                    <input type="hidden" name="booking_code" value="{{ $bookingCode }}">
                    <input type="hidden" name="appointment_at">
                    @if ($guest)
                        <input type="hidden" name="guest" value="1">
                        <div class="field">
                            <label for="qr-booking-name">Tu nombre</label>
                            <input id="qr-booking-name" class="input" type="text" name="guest_name" value="{{ old('guest_name') }}"
                                required minlength="2" maxlength="120" autocomplete="name" placeholder="Así te llamaremos en la barbería">
                            @error('guest_name')<p role="alert">{{ $message }}</p>@enderror
                        </div>
                    @endif
                    <fieldset class="qr-booking__services">
                        <legend>Servicios</legend>
                        @foreach ($services as $service)
                            <label class="qr-booking__option">
                                <input type="checkbox" name="product_ids[]" value="{{ $service->id }}" @checked(in_array($service->id, (array) old('product_ids'), false))>
                                <span>{{ $service->name }}</span>
                                <span class="qr-booking__price">COP ${{ number_format($service->price + round($service->price * $service->taxRate / 100, 2), 2, ',', '.') }}</span>
                            </label>
                        @endforeach
                    </fieldset>
                    <div class="field">
                        <label for="qr-booking-barber">Peluquero disponible</label>
                        <select id="qr-booking-barber" class="input" name="barber_user_id" required>
                            <option value="">Selecciona un peluquero</option>
                            @foreach ($slots as $slot)
                                <option value="{{ $slot['barber_id'] }}" @selected((int) old('barber_user_id') === (int) $slot['barber_id'])>{{ $slot['barber_name'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <p id="qr-booking-error" role="alert" hidden></p>
                    <button class="action" type="button" id="qr-booking-review">Revisar cupo</button>
                    <dialog class="surface qr-booking__confirm" id="qr-booking-confirm" aria-labelledby="qr-booking-title">
                        <h2 id="qr-booking-title">Confirmar reserva</h2>
                        <p id="qr-booking-summary" aria-live="polite"></p>
                        <ul id="qr-booking-summary-services"></ul>
                        <p id="qr-booking-summary-total"></p>
                        <div class="qr-booking__actions">
                            <button class="action action--soft" type="button" id="qr-booking-back">Volver</button>
                            <button class="action" type="submit" id="qr-booking-save">Confirmar reserva</button>
                        </div>
                    </dialog>
                </form>
            @endif
        </section>
    </section>
@endsection

@push('scripts')
    <script>
        (() => {
            const form = document.getElementById('qr-booking-form');
            if (!form) return;

            const barber = document.getElementById('qr-booking-barber');
            const confirmation = document.getElementById('qr-booking-confirm');
            const save = document.getElementById('qr-booking-save');
            const review = document.getElementById('qr-booking-review');
            const error = document.getElementById('qr-booking-error');
            const currency = new Intl.NumberFormat('es-CO', { style: 'currency', currency: 'COP', currencyDisplay: 'code' });

            review.addEventListener('click', async () => {
                error.hidden = true;
                const data = new FormData(form);
                const productIds = data.getAll('product_ids[]');
                if (!productIds.length) {
                    error.textContent = 'Selecciona al menos un servicio.';
                    error.hidden = false;
                    return;
                }
                const guestName = form.elements.guest_name;
                if (guestName) {
                    guestName.value = guestName.value.trim();
                    if (!guestName.reportValidity()) return;
                }
                if (!barber.reportValidity()) return;
                form.elements.appointment_at.value = '';
                const selectedBarber = barber.value;
                review.disabled = true;
                try {
                    const response = await fetch(form.dataset.quoteUrl, {
                        method: 'POST',
                        headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': data.get('_token') },
                        body: JSON.stringify({
                            booking_code: data.get('booking_code'),
                            guest: data.has('guest'),
                            barber_user_id: selectedBarber,
                            product_ids: productIds,
                        }),
                    });
                    const payload = await response.json();
                    if (!response.ok) throw new Error(payload.message || 'No fue posible consultar el cupo.');
                    if (barber.value !== selectedBarber || new FormData(form).getAll('product_ids[]').join(',') !== productIds.join(',')) return;
                    const slot = payload.slot;
                    if (!slot) throw new Error('Este peluquero no tiene un cupo continuo para los servicios elegidos en los próximos 30 días.');
                    form.elements.appointment_at.value = slot.scheduled_at;
                    document.getElementById('qr-booking-summary').textContent = [guestName?.value, slot.barber_name, slot.label, slot.duration_minutes + ' min'].filter(Boolean).join(' · ');
                    const serviceNames = slot.services.map(name => {
                        const item = document.createElement('li');
                        item.textContent = name;
                        return item;
                    });
                    document.getElementById('qr-booking-summary-services').replaceChildren(...serviceNames);
                    document.getElementById('qr-booking-summary-total').textContent = 'Total estimado ' + currency.format(slot.total);
                    confirmation.showModal();
                } catch (exception) {
                    error.textContent = exception instanceof SyntaxError ? 'No fue posible consultar el cupo.' : exception.message;
                    error.hidden = false;
                } finally {
                    review.disabled = false;
                }
            });
            document.getElementById('qr-booking-back').addEventListener('click', () => confirmation.close());
            form.addEventListener('submit', (event) => {
                if (!confirmation.open || event.submitter !== save) {
                    event.preventDefault();
                    return;
                }
                save.disabled = true;
            });
        })();
    </script>
@endpush
