@extends('storefront.layouts.app')

@push('styles')
.booking-workspace{padding:28px}.booking-service{display:flex;align-items:end;justify-content:space-between;gap:20px;padding-bottom:22px;border-bottom:1px solid var(--line)}.booking-service__copy h2{margin:0;font-size:21px}.booking-service__copy p{margin:6px 0 0;color:var(--soft);font-size:13px}.booking-service__select{width:min(360px,100%)}.booking-service__select label{display:block;margin-bottom:7px;font-size:12px;font-weight:700;color:var(--soft)}.booking-calendar__head{display:flex;align-items:center;justify-content:space-between;gap:15px;margin-top:24px}.booking-calendar__head h2{margin:0;font-family:Inter,sans-serif;font-size:15px}.booking-calendar__nav{display:flex;gap:7px}.booking-calendar__nav button{width:34px;height:34px;border:1px solid var(--line);border-radius:6px;background:var(--paper);color:var(--ink);cursor:pointer}.booking-calendar__nav button:hover{border-color:var(--forest);background:var(--forest-tint)}.booking-weekdays,.booking-calendar{display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:8px}.booking-weekdays{margin-top:22px;color:var(--soft);font-size:11px;font-weight:700;text-align:center;text-transform:uppercase}.booking-calendar{margin-top:9px}.booking-day{min-height:68px;border:1px solid var(--line);border-radius:8px;background:var(--paper);color:var(--ink);cursor:pointer;font-size:15px;font-weight:700}.booking-day:hover:not(:disabled){border-color:var(--forest);background:var(--forest-tint);color:var(--forest-dark)}.booking-day:disabled{border-color:transparent;background:var(--paper-soft);color:#a8abad;cursor:not-allowed}.booking-day--available::after{content:'Disponible';display:block;margin-top:4px;color:var(--forest);font-size:9px;font-weight:700}.booking-empty-day{min-height:68px}.booking-help{margin:17px 0 0;color:var(--soft);font-size:12px}.booking-modal{width:min(470px,calc(100vw - 32px));border:1px solid var(--line);border-radius:14px;background:var(--paper);color:var(--ink);padding:0;box-shadow:0 24px 70px rgba(18,30,38,.25)}.booking-modal::backdrop{background:rgba(18,30,38,.45);backdrop-filter:blur(2px)}.booking-modal__head{display:flex;align-items:start;justify-content:space-between;gap:18px;padding:24px 24px 18px;border-bottom:1px solid var(--line)}.booking-modal__head h2{margin:0;font-size:25px}.booking-modal__head p{margin:6px 0 0;color:var(--soft);font-size:13px}.booking-modal__close{border:0;background:transparent;color:var(--soft);font-size:22px;cursor:pointer}.booking-hours{display:grid;grid-template-columns:repeat(3,1fr);gap:10px;padding:22px 24px}.booking-hour{min-height:42px;border:1px solid var(--line);border-radius:6px;background:var(--paper);color:var(--ink);font-weight:700;cursor:pointer}.booking-hour:hover,.booking-hour.is-selected{border-color:var(--forest);background:var(--forest);color:#fff}.booking-modal__foot{display:flex;justify-content:flex-end;gap:8px;padding:16px 24px;border-top:1px solid var(--line)}.booking-modal__foot button:disabled{opacity:.45;cursor:not-allowed}body[data-shop-mode=dark] .booking-day:hover:not(:disabled){border-color:#8fc6ab;background:#25443b;color:#d9f1e5}body[data-shop-mode=dark] .booking-day--available::after{color:#9fd6be}body[data-shop-mode=dark] .booking-day:disabled{background:#151a1f;color:#707a83}body[data-shop-mode=dark] .booking-calendar__nav button:hover{border-color:#8fc6ab;background:#25443b;color:#d9f1e5}body[data-shop-mode=dark] .booking-hour:hover,body[data-shop-mode=dark] .booking-hour.is-selected{border-color:#8fc6ab;background:#2f6656;color:#fff}body[data-shop-mode=dark] .booking-modal__close:hover{color:#d9f1e5}@media(max-width:700px){.booking-workspace{padding:21px}.booking-service{align-items:stretch;flex-direction:column}.booking-service__select{width:100%}.booking-weekdays,.booking-calendar{gap:5px}.booking-day{min-height:52px;font-size:13px}.booking-empty-day{min-height:52px}.booking-day--available::after{font-size:8px}.booking-hours{grid-template-columns:repeat(2,1fr)}}
.booking-day--available::after{content:'Atención'}.booking-confirm-modal{width:min(430px,calc(100vw - 32px))}.booking-confirm-modal__body{padding:24px}.booking-confirm-modal__body h2{margin:0;font-size:24px}.booking-confirm-modal__body p{margin:8px 0 0;color:var(--soft);font-size:14px}.booking-confirm-modal__summary{margin-top:18px;padding:14px;border-radius:9px;background:var(--paper-soft);color:var(--ink);font-size:14px;font-weight:700;line-height:1.55}.booking-confirm-modal__actions{display:flex;justify-content:flex-end;gap:8px;margin-top:22px}body[data-shop-mode=dark] .booking-confirm-modal__summary{background:#151a1f;color:#e8edf0}
@endpush

@push('styles')
.booking-services{margin:20px 0 0;padding:0;border:0}.booking-services__legend{margin-bottom:8px;color:var(--soft);font-size:12px;font-weight:700}.booking-services__option{display:flex;align-items:center;gap:10px;padding:10px 0;border-bottom:1px solid var(--line);cursor:pointer}.booking-services__price{margin-left:auto;white-space:nowrap;color:var(--soft);font-size:13px}
/* Mantiene los estados interactivos de agenda dentro de la paleta elegida también en modo oscuro. */
body[data-shop-mode=dark] .booking-day:hover:not(:disabled),
body[data-shop-mode=dark] .booking-calendar__nav button:hover{border-color:var(--forest);background:var(--forest-tint);color:var(--forest)}
body[data-shop-mode=dark] .booking-day--available::after{color:var(--forest)}
body[data-shop-mode=dark] .booking-hour:hover,
body[data-shop-mode=dark] .booking-hour.is-selected{border-color:var(--forest);background:var(--forest);color:#fff}
body[data-shop-mode=dark] .booking-modal__close:hover{color:var(--forest)}
@endpush

@section('content')
<section class="shop-page">
    <header class="page-header"><div><div class="eyebrow">Reserva en línea</div><h1>{{ $appointmentLabel }}</h1><p>Selecciona tus servicios{{ $barbers->isNotEmpty() ? ' y el peluquero' : '' }}, y pulsa una fecha disponible para ver sus horas.</p></div></header>
    @if($services->isNotEmpty())
        <section class="surface booking-workspace">
            <div class="booking-service"><div class="booking-service__copy"><h2>Elige tus servicios</h2><p>Puedes combinar varios servicios. Los días resaltados tienen cupo para todos.</p></div>@if($barbers->isNotEmpty())<div class="booking-service__select"><label for="booking-barber">Peluquero</label><select id="booking-barber" class="input" required><option value="">Selecciona un peluquero</option>@foreach($barbers as $barber)<option value="{{ $barber->id }}">{{ $barber->name }}</option>@endforeach</select></div>@endif</div>
            <fieldset class="booking-services" id="booking-services"><legend class="booking-services__legend">Servicios</legend>@foreach($services as $service)<label class="booking-services__option"><input type="checkbox" value="{{ $service->id }}" data-name="{{ $service->name }}" data-price="{{ $service->price + round($service->price * $service->taxRate / 100, 2) }}" @checked($loop->first)><span>{{ $service->name }}</span><span class="booking-services__price">COP ${{ number_format($service->price + round($service->price * $service->taxRate / 100, 2), 0, ',', '.') }}</span></label>@endforeach</fieldset>
            <div class="booking-calendar__head"><h2 id="booking-month"></h2><div class="booking-calendar__nav"><button type="button" id="booking-previous" aria-label="Mes anterior">‹</button><button type="button" id="booking-next" aria-label="Mes siguiente">›</button></div></div>
            <div class="booking-weekdays"><span>Dom</span><span>Lun</span><span>Mar</span><span>Mié</span><span>Jue</span><span>Vie</span><span>Sáb</span></div>
            <div id="booking-calendar" class="booking-calendar" aria-label="Calendario de reservas"></div>
            <p class="booking-help">Selecciona un día de atención para consultar sus cupos.</p>
        </section>
    @else
        <div class="surface" style="padding:42px;text-align:center;color:var(--soft)"><strong style="display:block;color:var(--ink);font-size:18px">Aún no hay servicios disponibles para reservar.</strong><p style="max-width:520px;margin:10px auto 0">El administrador debe crear en el POS un producto de tipo <strong>Servicio</strong>, definir su precio y habilitarlo para la tienda virtual. Luego aparecerá aquí junto con los horarios de atención.</p></div>
    @endif
</section>

<dialog id="booking-hours-modal" class="booking-modal"><div class="booking-modal__head"><div><h2 id="booking-modal-title">Horas disponibles</h2><p id="booking-modal-service"></p></div><button type="button" class="booking-modal__close" id="booking-modal-close" aria-label="Cerrar">×</button></div>
<div id="booking-hours" class="booking-hours" aria-live="polite"></div><form id="booking-form" method="POST" action="{{ route('shop.appointments.store') }}">@csrf
<div id="booking-selection-fields" hidden></div><input type="hidden" name="appointment_at" id="booking-appointment-at"><div class="booking-modal__foot"><button type="button" class="action action--soft" id="booking-cancel">Cancelar</button><button class="action" id="booking-confirm" disabled>{{ $appointmentLabel }}</button></div></form></dialog>
<dialog id="booking-confirm-modal" class="booking-modal booking-confirm-modal"><div class="booking-confirm-modal__body"><div class="eyebrow">Último paso</div><h2>Confirmar reserva</h2><p>Revisa los datos antes de registrar tu cita.</p><div id="booking-confirm-summary" class="booking-confirm-modal__summary"></div><div class="booking-confirm-modal__actions"><button type="button" class="action action--soft" id="booking-confirm-cancel">Volver</button><button type="button" class="action" id="booking-confirm-accept">Confirmar reserva</button></div></div></dialog>
@endsection

@push('scripts')
<script>
(() => {
    const servicesBox = document.getElementById('booking-services');
    if (!servicesBox) return;
    const barber = document.getElementById('booking-barber');
    const calendar = document.getElementById('booking-calendar');
    const monthLabel = document.getElementById('booking-month');
    const modal = document.getElementById('booking-hours-modal');
    const hours = document.getElementById('booking-hours');
    const title = document.getElementById('booking-modal-title');
    const serviceLabel = document.getElementById('booking-modal-service');
    const selectionFields = document.getElementById('booking-selection-fields');
    const appointmentField = document.getElementById('booking-appointment-at');
    const confirm = document.getElementById('booking-confirm');
    const currency = new Intl.NumberFormat('es-CO', { style: 'currency', currency: 'COP', currencyDisplay: 'code', maximumFractionDigits: 0 });
    let dateRequest;
    let slotsRequest;
    let daySlots = [];

    const selectedServices = () => [...servicesBox.querySelectorAll('input[type=checkbox]:checked')];
    const selectedBarberName = () => barber && barber.value ? barber.options[barber.selectedIndex].textContent : '';
    const selectionReady = () => selectedServices().length > 0 && (!barber || barber.value !== '');
    const selectionParams = (url) => {
        selectedServices().forEach((input) => url.searchParams.append('product_ids[]', input.value));
        if (barber && barber.value) url.searchParams.set('barber_user_id', barber.value);
        return url;
    };
    const serviceSummary = () => {
        const services = selectedServices();
        const total = services.reduce((sum, input) => sum + Number(input.dataset.price || 0), 0);
        return services.map((input) => input.dataset.name).join(', ') + ' · ' + currency.format(total);
    };

    const message = (container, text) => {
        const paragraph = document.createElement('p');
        paragraph.className = 'booking-help';
        paragraph.style.gridColumn = '1 / -1';
        paragraph.textContent = text;
        container.replaceChildren(paragraph);
    };

    const renderHours = () => {
        appointmentField.value = '';
        confirm.disabled = true;
        hours.replaceChildren();
        daySlots.forEach(slot => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'booking-hour';
            button.dataset.time = slot.value;
            button.textContent = slot.label;
            hours.append(button);
        });
    };

    const bookingForm = document.getElementById('booking-form');
    const confirmationModal = document.getElementById('booking-confirm-modal');
    const confirmationSummary = document.getElementById('booking-confirm-summary');
    let bookingConfirmed = false;
    const datesUrl = @json(route('shop.appointment-dates'));
    const slotsUrl = @json(route('shop.appointment-slots'));
    const headers = { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' };
    const availableDates = new Set();
    let visibleMonth = new Date(new Date().getFullYear(), new Date().getMonth(), 1);
    const iso = (date) => `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2,'0')}-${String(date.getDate()).padStart(2,'0')}`;

    const render = () => {
        monthLabel.textContent = new Intl.DateTimeFormat('es-CO', { month: 'long', year: 'numeric' }).format(visibleMonth);
        calendar.innerHTML = '';
        for (let i = 0; i < visibleMonth.getDay(); i += 1) calendar.insertAdjacentHTML('beforeend', '<span class="booking-empty-day"></span>');
        const totalDays = new Date(visibleMonth.getFullYear(), visibleMonth.getMonth() + 1, 0).getDate();
        for (let day = 1; day <= totalDays; day += 1) {
            const value = iso(new Date(visibleMonth.getFullYear(), visibleMonth.getMonth(), day));
            const enabled = availableDates.has(value);
            calendar.insertAdjacentHTML('beforeend', `<button type="button" class="booking-day ${enabled ? 'booking-day--available' : ''}" data-date="${value}" ${enabled ? '' : 'disabled'}>${day}</button>`);
        }
    };

    const loadDates = async () => {
        slotsRequest?.abort();
        if (modal.open) modal.close();
        dateRequest?.abort();
        availableDates.clear();
        render();
        if (!selectedServices().length) {
            message(calendar, 'Selecciona al menos un servicio para ver los días disponibles.');
            return;
        }
        if (barber && !barber.value) {
            message(calendar, 'Selecciona el peluquero que te atenderá para ver sus días disponibles.');
            return;
        }
        dateRequest = new AbortController();
        try {
            const url = selectionParams(new URL(datesUrl, window.location.origin));
            const response = await fetch(url, { headers, credentials: 'same-origin', cache: 'no-store', signal: dateRequest.signal });
            const payload = await response.json();
            if (!response.ok) throw new Error(payload.message || 'No fue posible consultar las fechas.');
            (payload.dates || []).forEach((date) => availableDates.add(date));
            render();
            if (!availableDates.size) message(calendar, 'En este momento no hay días de atención programados.');
        } catch (error) {
            if (error.name !== 'AbortError') message(calendar, error.message || 'No fue posible cargar las fechas.');
        }
    };

    calendar.addEventListener('click', async (event) => {
        const day = event.target.closest('[data-date]');
        if (!day || day.disabled || !selectionReady()) return;
        const selectedDate = day.dataset.date;
        title.textContent = new Intl.DateTimeFormat('es-CO', { weekday: 'long', day: 'numeric', month: 'long' }).format(new Date(`${selectedDate}T12:00:00`));
        serviceLabel.textContent = [serviceSummary(), selectedBarberName()].filter(Boolean).join(' · ');
        message(hours, 'Cargando horas disponibles…');
        daySlots = [];
        appointmentField.value = '';
        confirm.disabled = true;
        modal.showModal();
        slotsRequest?.abort();
        slotsRequest = new AbortController();
        try {
            const url = selectionParams(new URL(slotsUrl, window.location.origin));
            url.searchParams.set('date', selectedDate);
            const response = await fetch(url, { headers, credentials: 'same-origin', cache: 'no-store', signal: slotsRequest.signal });
            const payload = await response.json();
            if (!response.ok) throw new Error(payload.message || 'No fue posible consultar las horas.');
            daySlots = payload.slots || [];
            if (!daySlots.length) {
                message(hours, 'Ya no quedan cupos con tiempo para estos servicios. Elige otra fecha.');
                return;
            }
            renderHours();
        } catch (error) {
            if (error.name !== 'AbortError') message(hours, error.message || 'No fue posible cargar las horas.');
        }
    });

    hours.addEventListener('click', (event) => {
        const hour = event.target.closest('[data-time]');
        if (!hour) return;
        hours.querySelectorAll('.booking-hour').forEach((button) => button.classList.toggle('is-selected', button === hour));
        appointmentField.value = hour.dataset.time;
        const fields = selectedServices().map((input) => Object.assign(document.createElement('input'), { type: 'hidden', name: 'product_ids[]', value: input.value }));
        if (barber && barber.value) fields.push(Object.assign(document.createElement('input'), { type: 'hidden', name: 'barber_user_id', value: barber.value }));
        selectionFields.replaceChildren(...fields);
        confirm.disabled = false;
    });
    servicesBox.addEventListener('change', loadDates);
    barber?.addEventListener('change', loadDates);
    document.getElementById('booking-previous').addEventListener('click', () => { visibleMonth = new Date(visibleMonth.getFullYear(), visibleMonth.getMonth() - 1, 1); render(); });
    document.getElementById('booking-next').addEventListener('click', () => { visibleMonth = new Date(visibleMonth.getFullYear(), visibleMonth.getMonth() + 1, 1); render(); });
    [document.getElementById('booking-modal-close'), document.getElementById('booking-cancel')].forEach((button) => button.addEventListener('click', () => modal.close()));
    bookingForm.addEventListener('submit', (event) => {
        if (bookingConfirmed) return;
        event.preventDefault();
        const selectedHour = hours.querySelector('.booking-hour.is-selected')?.textContent || '';
        const selectedDate = title.textContent || '';
        confirmationSummary.textContent = [serviceSummary(), selectedBarberName(), selectedDate, selectedHour].filter(Boolean).join(' · ');
        confirmationModal.showModal();
    });
    document.getElementById('booking-confirm-cancel').addEventListener('click', () => confirmationModal.close());
    document.getElementById('booking-confirm-accept').addEventListener('click', () => { bookingConfirmed = true; confirmationModal.close(); bookingForm.requestSubmit(); });
    loadDates();
})();
</script>
@endpush
