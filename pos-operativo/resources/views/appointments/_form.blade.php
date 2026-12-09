@csrf
<div class="form-grid">
    <div><label class="field-label">Cliente</label><select name="customer_id" class="select select-bordered w-full" required><option value="">Selecciona</option>@foreach($customers as $customer)<option value="{{ $customer->id }}" @selected((int) old('customer_id', $appointment->customer_id ?? 0) === $customer->id)>{{ $customer->name }}{{ $customer->document ? ' - '.$customer->document : '' }}</option>@endforeach</select>@error('customer_id')<p class="text-error text-xs">{{ $message }}</p>@enderror</div>
    @if (($appointment ?? null)?->billableServices()->count() > 1)
        <div>
            <label class="field-label">Servicios facturables</label>
            <p>{{ $appointment->serviceNames() }}</p>
            <input id="appointment-service" type="hidden" name="product_id" value="{{ $appointment->product_id }}">
        </div>
    @else
    <div><label class="field-label">Servicio facturable</label><select id="appointment-service" name="product_id" class="select select-bordered w-full" required><option value="">Selecciona</option>@foreach($services as $service)<option value="{{ $service->id }}" @selected((int) old('product_id', $appointment->product_id ?? 0) === $service->id)>{{ $service->name }} · {{ number_format((float) $service->sale_price, 0) }}</option>@endforeach</select>@error('product_id')<p class="text-error text-xs">{{ $message }}</p>@enderror</div>
    @endif
    @if($barbers->isNotEmpty())<div><label class="field-label" for="appointment-barber">Barbero asignado</label><select id="appointment-barber" name="barber_user_id" class="select select-bordered w-full">@unless($personalBarberId)<option value="">Sin asignar</option>@endunless @foreach($barbers as $barber)<option value="{{ $barber->id }}" @selected((int) old('barber_user_id', $appointment->barber_user_id ?? $personalBarberId) === $barber->id)>{{ $barber->name }}</option>@endforeach</select><p class="mt-1 text-xs text-base-content/60">El corte atendido se incluirá en el reporte de este barbero.</p>@error('barber_user_id')<p class="text-error text-xs">{{ $message }}</p>@enderror</div>@endif
    <div><label class="field-label">Sucursal</label><select name="branch_id" class="select select-bordered w-full"><option value="">Sin definir</option>@foreach($branches as $branch)<option value="{{ $branch->id }}" @selected((int) old('branch_id', $appointment->branch_id ?? 0) === $branch->id)>{{ $branch->name }}</option>@endforeach</select></div>
    <div><label class="field-label">Fecha disponible</label><select id="appointment-date" class="select select-bordered w-full" required disabled><option value="">Selecciona primero un servicio</option></select></div>
    <div><label class="field-label">Hora disponible</label><select id="appointment-time" name="scheduled_at" class="select select-bordered w-full" required disabled data-selected="{{ old('scheduled_at', optional($appointment->scheduled_at ?? null)->format('Y-m-d H:i:s')) }}"><option value="">Selecciona primero una fecha</option></select>@error('scheduled_at')<p class="text-error text-xs">{{ $message }}</p>@enderror<input type="hidden" name="duration_minutes" value="30"></div>
    <div><label class="field-label">Estado</label><select name="status" class="select select-bordered w-full" required>@foreach($statusOptions as $value => $label)<option value="{{ $value }}" @selected(old('status', $appointment->status ?? \App\Models\Appointment::STATUS_PENDING) === $value)>{{ $label }}</option>@endforeach</select></div>
    <div class="sm:col-span-2"><label class="field-label">Notas</label><textarea name="notes" rows="3" class="textarea textarea-bordered w-full">{{ old('notes', $appointment->notes ?? '') }}</textarea></div>
</div>
<div class="mt-6 flex gap-2"><button class="btn btn-primary" @if(empty($appointment->id)) data-confirm="¿Confirmas que deseas asignar esta cita?" data-confirm-title="Confirmar cita" data-confirm-action="Asignar cita" @endif>Guardar cita</button><a href="{{ route('appointments.index') }}" class="btn btn-outline">Cancelar</a></div>

<script>
(() => {
    const service = document.getElementById('appointment-service');
    const barber = document.getElementById('appointment-barber');
    const initialBarber = barber?.value;
    const date = document.getElementById('appointment-date');
    const time = document.getElementById('appointment-time');
    const appointmentId = @json(($appointment->id ?? null));
    const datesUrl = @json(route('appointments.available-dates'));
    const slotsUrl = @json(route('appointments.available-slots'));
    const selectedTime = time.dataset.selected;
    const selectedDate = selectedTime ? selectedTime.slice(0, 10) : null;
    const headers = { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' };

    const resetTimes = (message = 'Selecciona primero una fecha') => {
        time.disabled = true;
        time.innerHTML = `<option value="">${message}</option>`;
    };

    const loadDates = async () => {
        resetTimes();
        date.disabled = true;
        date.innerHTML = '<option value="">Cargando fechas disponibles…</option>';
        if (!service.value) {
            date.innerHTML = '<option value="">Selecciona primero un servicio</option>';
            return;
        }
        try {
            const url = new URL(datesUrl, window.location.origin);
            if (barber?.value) url.searchParams.set('barber_user_id', barber.value);
            if (appointmentId) url.searchParams.set('except_appointment_id', appointmentId);
            const response = await fetch(url, { headers, credentials: 'same-origin' });
            const payload = await response.json();
            if (!response.ok) throw new Error(payload.message || 'No fue posible consultar las fechas.');
            const dates = payload.dates || [];
            date.innerHTML = '<option value="">Selecciona una fecha</option>';
            dates.forEach((value) => {
                const label = new Intl.DateTimeFormat('es-CO', { weekday: 'long', day: 'numeric', month: 'long' }).format(new Date(`${value}T12:00:00`));
                date.add(new Option(label.charAt(0).toUpperCase() + label.slice(1), value));
            });
            if (!dates.length) date.innerHTML = '<option value="">No hay fechas disponibles</option>';
            date.disabled = !dates.length;
            if (selectedDate && barber?.value === initialBarber && dates.includes(selectedDate)) {
                date.value = selectedDate;
                date.dispatchEvent(new Event('change'));
            }
        } catch (error) {
            date.innerHTML = `<option value="">${error.message || 'No fue posible consultar las fechas.'}</option>`;
        }
    };

    date.addEventListener('change', async () => {
        resetTimes('Cargando horarios…');
        if (!date.value) return;
        try {
            const url = new URL(slotsUrl, window.location.origin);
            url.searchParams.set('date', date.value);
            if (barber?.value) url.searchParams.set('barber_user_id', barber.value);
            if (appointmentId) url.searchParams.set('except_appointment_id', appointmentId);
            const response = await fetch(url, { headers, credentials: 'same-origin' });
            const payload = await response.json();
            if (!response.ok) throw new Error(payload.message || 'No fue posible consultar los horarios.');
            const slots = payload.slots || [];
            time.innerHTML = '<option value="">Selecciona una hora</option>';
            slots.forEach((slot) => time.add(new Option(slot.label, slot.value, false, slot.value === selectedTime && barber?.value === initialBarber)));
            if (!slots.length) time.innerHTML = '<option value="">No hay horarios disponibles</option>';
            time.disabled = !slots.length;
        } catch (error) {
            time.innerHTML = `<option value="">${error.message || 'No fue posible consultar los horarios.'}</option>`;
        }
    });

    service.addEventListener('change', loadDates);
    barber?.addEventListener('change', loadDates);
    if (service.value) loadDates();
})();
</script>
