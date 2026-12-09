@extends('layouts.admin')

@section('title', 'Horarios disponibles')

@section('content')
    <div class="page-header">
        <div class="page-header-row">
            <div>
                <h1 class="page-title">Horarios disponibles</h1>
                <p class="page-subtitle">Elige los días, franjas de atención y duración de cada cita para la tienda virtual.</p>
            </div>
            <div class="page-actions"><button type="button" id="open-unavailable-dates" class="btn btn-outline btn-sm"><i class="fa-regular fa-calendar-xmark"></i> Fechas sin atención</button><a class="btn btn-outline btn-sm" href="{{ route('appointments.index') }}"><i class="fa-solid fa-arrow-left"></i> Volver a la agenda</a></div>
        </div>
    </div>

    @unless($hasBookableService)
        <div class="mt-6 alert alert-info">
            <i class="fa-solid fa-circle-info"></i>
            <div>
                <p class="font-semibold">Para recibir reservas en la tienda necesitas un servicio facturable.</p>
                <p class="mt-1 text-sm">El horario define cuándo atiendes; el servicio define qué puede reservar el cliente y qué se facturará después.</p>
            </div>
            <a class="btn btn-primary btn-sm" href="{{ route('products.create', ['product_type' => \App\Models\Product::TYPE_SERVICE, 'is_visible_ecommerce' => 1]) }}">Crear servicio para reservas</a>
        </div>
    @endunless

    @if($barbers->isNotEmpty())
        <form method="GET" action="{{ route('appointments.schedule.edit') }}" class="mt-6 flex flex-wrap items-end gap-3">
            <div>
                <label for="schedule-owner" class="field-label">Agenda de atención</label>
                <select id="schedule-owner" name="barber_user_id" class="select select-bordered">
                    <option value="0">Horario general</option>
                    @foreach($barbers as $barber)
                        <option value="{{ $barber->id }}" @selected($barberId === $barber->id)>{{ $barber->name }}</option>
                    @endforeach
                </select>
            </div>
            <button class="btn btn-outline" type="submit">Ver horario</button>
        </form>
        <p class="mt-2 text-sm text-base-content/70">Para recibir reservas desde el QR, guarda los turnos de cada peluquero. Las fechas sin atención aplican a toda la barbería.</p>
    @endif

    <section class="mt-6 panel">
        <div class="border-b border-base-200/80 px-5 py-4 sm:px-6"><p class="font-semibold">Configuración semanal</p><p class="mt-1 text-sm text-base-content/60">Los clientes solo verán los horarios marcados como disponibles.</p></div>
        <div class="panel-body">
            <form method="POST" action="{{ route('appointments.schedule.update') }}">
                @csrf
                @method('PUT')
                <input type="hidden" name="barber_user_id" value="{{ $barberId }}">
                <div class="overflow-x-auto">
                    <table class="table schedule-table min-w-[760px]">
                        <thead><tr><th>Día</th><th>Turno</th><th>Disponible</th><th>Desde</th><th>Hasta</th><th>Duración por cita</th></tr></thead>
                        <tbody>
                            @foreach($days as $day => $label)
                                @php($daySchedules = $schedules->get($day, collect())->keyBy('period'))
                                @foreach([1 => 'Mañana', 2 => 'Tarde'] as $period => $periodLabel)
                                    @php($schedule = $daySchedules->get($period))
                                    <tr>
                                        @if($loop->first)<td class="schedule-day font-semibold" rowspan="2">{{ $label }}</td>@endif
                                        <td><span class="text-sm font-medium">{{ $periodLabel }}</span><br><span class="text-xs text-base-content/50">Turno {{ $period }}</span></td>
                                        <td><label class="inline-flex cursor-pointer items-center gap-2"><input type="checkbox" class="checkbox checkbox-primary" name="schedule[{{ $day }}][{{ $period }}][is_open]" value="1" @checked(old("schedule.$day.$period.is_open", session()->hasOldInput() ? false : $schedule?->is_open))><span class="text-sm">Disponible</span></label></td>
                                        <td data-label="Desde"><input type="time" class="input input-bordered input-sm w-32" name="schedule[{{ $day }}][{{ $period }}][starts_at]" value="{{ old("schedule.$day.$period.starts_at", substr((string) $schedule?->starts_at, 0, 5)) }}"></td>
                                        <td data-label="Hasta"><input type="time" class="input input-bordered input-sm w-32" name="schedule[{{ $day }}][{{ $period }}][ends_at]" value="{{ old("schedule.$day.$period.ends_at", substr((string) $schedule?->ends_at, 0, 5)) }}"></td>
                                        <td data-label="Duración por cita" class="schedule-duration"><select class="select select-bordered select-sm w-36" name="schedule[{{ $day }}][{{ $period }}][slot_minutes]">@foreach([15,20,30,45,60,90,120] as $minutes)<option value="{{ $minutes }}" @selected((int) old("schedule.$day.$period.slot_minutes", $schedule?->slot_minutes ?? 30) === $minutes)>{{ $minutes }} minutos</option>@endforeach</select></td>
                                    </tr>
                                @endforeach
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="mt-6 flex flex-wrap items-center gap-2 border-t border-base-200 pt-5"><button class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Guardar horarios</button><a class="btn btn-ghost" href="{{ route('appointments.index') }}">Cancelar</a></div>
            </form>
        </div>
    </section>

    <dialog id="unavailable-dates-modal" class="appointment-blackout-dialog">
        <div class="appointment-blackout-dialog__head"><div><h2>Fechas sin atención</h2><p>Marca los días en los que no atenderás. No aparecerán como disponibles para reservar.</p></div><button type="button" class="btn btn-ghost btn-sm" data-close-unavailable-dates aria-label="Cerrar">Cerrar</button></div>
        <div class="appointment-calendar__toolbar"><button type="button" class="btn btn-outline btn-sm" id="calendar-previous"><i class="fa-solid fa-chevron-left"></i></button><strong id="calendar-month"></strong><button type="button" class="btn btn-outline btn-sm" id="calendar-next"><i class="fa-solid fa-chevron-right"></i></button></div>
        <div class="appointment-calendar__weekdays"><span>Dom</span><span>Lun</span><span>Mar</span><span>Mié</span><span>Jue</span><span>Vie</span><span>Sáb</span></div>
        <div id="unavailable-dates-calendar" class="appointment-calendar" aria-label="Calendario de fechas sin atención"></div>
        <p id="unavailable-dates-summary" class="appointment-calendar__summary">No hay fechas bloqueadas.</p>
        <div class="appointment-blackout-dialog__actions"><button type="button" class="btn btn-ghost" data-close-unavailable-dates>Cancelar</button><button type="button" id="save-unavailable-dates" class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Guardar fechas</button></div>
    </dialog>

    <script>
    (() => {
        const modal = document.getElementById('unavailable-dates-modal');
        const open = document.getElementById('open-unavailable-dates');
        const calendar = document.getElementById('unavailable-dates-calendar');
        const monthLabel = document.getElementById('calendar-month');
        const summary = document.getElementById('unavailable-dates-summary');
        const token = document.querySelector('meta[name="csrf-token"]')?.content;
        const readUrl = @json(route('appointments.unavailable-dates'));
        const saveUrl = @json(route('appointments.unavailable-dates.update'));
        const selected = new Set();
        let visibleMonth = new Date(new Date().getFullYear(), new Date().getMonth(), 1);
        const format = (date) => `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
        const today = format(new Date());

        const render = () => {
            monthLabel.textContent = new Intl.DateTimeFormat('es-CO', { month: 'long', year: 'numeric' }).format(visibleMonth);
            calendar.innerHTML = '';
            const firstDay = visibleMonth.getDay();
            const days = new Date(visibleMonth.getFullYear(), visibleMonth.getMonth() + 1, 0).getDate();
            for (let blank = 0; blank < firstDay; blank += 1) calendar.insertAdjacentHTML('beforeend', '<span class="appointment-calendar__empty"></span>');
            for (let day = 1; day <= days; day += 1) {
                const date = new Date(visibleMonth.getFullYear(), visibleMonth.getMonth(), day);
                const value = format(date);
                const disabled = value < today;
                calendar.insertAdjacentHTML('beforeend', `<button type="button" class="appointment-calendar__day ${selected.has(value) ? 'is-selected' : ''}" data-date="${value}" ${disabled ? 'disabled' : ''}>${day}</button>`);
            }
            summary.textContent = selected.size ? `${selected.size} fecha(s) sin atención seleccionada(s).` : 'No hay fechas bloqueadas.';
        };

        calendar.addEventListener('click', (event) => {
            const button = event.target.closest('[data-date]');
            if (!button || button.disabled) return;
            const value = button.dataset.date;
            selected.has(value) ? selected.delete(value) : selected.add(value);
            render();
        });
        document.getElementById('calendar-previous').addEventListener('click', () => { visibleMonth = new Date(visibleMonth.getFullYear(), visibleMonth.getMonth() - 1, 1); render(); });
        document.getElementById('calendar-next').addEventListener('click', () => { visibleMonth = new Date(visibleMonth.getFullYear(), visibleMonth.getMonth() + 1, 1); render(); });
        document.querySelectorAll('[data-close-unavailable-dates]').forEach((button) => button.addEventListener('click', () => modal.close()));

        open.addEventListener('click', async () => {
            try {
                const response = await fetch(readUrl, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
                const payload = await response.json();
                if (!response.ok) throw new Error(payload.message || 'No fue posible consultar las fechas.');
                selected.clear();
                (payload.dates || []).forEach((date) => selected.add(date));
                render();
                modal.showModal();
            } catch (error) { window.alert(error.message || 'No fue posible consultar las fechas.'); }
        });
        document.getElementById('save-unavailable-dates').addEventListener('click', async () => {
            try {
                const response = await fetch(saveUrl, { method: 'PUT', credentials: 'same-origin', headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token }, body: JSON.stringify({ dates: [...selected].sort() }) });
                const payload = await response.json();
                if (!response.ok) throw new Error(payload.message || 'No fue posible guardar las fechas.');
                modal.close();
                window.location.reload();
            } catch (error) { window.alert(error.message || 'No fue posible guardar las fechas.'); }
        });
    })();
    </script>
@endsection
