@extends('storefront.layouts.app')

@push('styles')
.customer-appointments{display:grid;gap:12px;margin-top:22px}.customer-appointment{display:flex;align-items:center;justify-content:space-between;gap:20px}.customer-appointment__service{font-size:16px;font-weight:700}.customer-appointment__date{margin-top:5px;color:var(--soft);font-size:13px}.customer-appointment__side{display:flex;align-items:center;gap:12px}.customer-appointment__status{border-radius:99px;background:var(--forest-tint);color:var(--forest-dark);padding:5px 10px;font-size:11px;font-weight:700}.customer-appointment__status--cancelled{background:var(--clay-tint);color:#74351f}.customer-appointment__status--completed,.customer-appointment__status--no_show{background:var(--slate-tint);color:var(--slate)}.customer-appointment__cancel{border:1px solid var(--clay);background:transparent;color:var(--clay)}.customer-appointment__cancel:hover{border-color:var(--clay);background:var(--clay-tint);color:#74351f;text-decoration:none}.customer-cancel-modal{width:min(430px,calc(100vw - 32px));padding:0;border:1px solid var(--line);border-radius:14px;background:var(--paper);color:var(--ink);box-shadow:0 24px 70px rgba(18,30,38,.25)}.customer-cancel-modal::backdrop{background:rgba(18,30,38,.55);backdrop-filter:blur(2px)}.customer-cancel-modal__body{padding:25px}.customer-cancel-modal__body h2{margin:0;font-size:24px}.customer-cancel-modal__body p{margin:8px 0 0;color:var(--soft)}.customer-cancel-modal__details{margin-top:18px;padding:14px;border-radius:9px;background:var(--paper-soft);font-size:14px;font-weight:700;line-height:1.5}.customer-cancel-modal__actions{display:flex;justify-content:flex-end;gap:8px;margin-top:22px}.customer-cancel-modal__confirm{border-color:var(--clay)!important;background:var(--clay)!important;color:#fff!important}body[data-shop-mode=dark] .customer-appointment__status{background:#25443b;color:#d9f1e5}body[data-shop-mode=dark] .customer-appointment__status--cancelled{background:#4a302a;color:#ffd1c3}body[data-shop-mode=dark] .customer-appointment__status--completed,body[data-shop-mode=dark] .customer-appointment__status--no_show{background:#303b47;color:#d8e3ef}body[data-shop-mode=dark] .customer-appointment__cancel{border-color:#ffad98!important;background:#4a302a!important;color:#ffd1c3!important}body[data-shop-mode=dark] .customer-appointment__cancel:hover{border-color:#ffd1c3!important;background:#66362e!important;color:#fff0eb!important}body[data-shop-mode=dark] .customer-cancel-modal{border-color:#3a4550;background:#20272d;color:#e8edf0}body[data-shop-mode=dark] .customer-cancel-modal__details{background:#151a1f;color:#e8edf0}@media(max-width:640px){.customer-appointment{align-items:flex-start;flex-direction:column}.customer-appointment__side{width:100%;justify-content:space-between}}
@endpush

@push('styles')
/* Citas: los estados positivos y la acción de agenda respetan la marca en tema oscuro. */
body[data-shop-mode=dark] .customer-appointment__status{background:var(--forest-tint);color:var(--forest)}
@endpush

@section('content')
<section class="shop-page">
    <header class="page-header"><div><div class="eyebrow">Tu cuenta</div><h1>Mis citas</h1><p>Consulta tus reservas y cancela las que aún estén pendientes o confirmadas.</p></div><a class="action action--soft" href="{{ route('shop.appointments') }}">{{ $appointmentLabel }}</a></header>
    <section class="surface">
        <h2>Reservas registradas</h2>
        <div class="customer-appointments">
            @forelse($appointments as $appointment)
                @php($statusLabels = ['pending' => 'Pendiente', 'confirmed' => 'Confirmada', 'completed' => 'Atendida', 'cancelled' => 'Cancelada', 'no_show' => 'No asistió'])
                <article class="line-item customer-appointment"><div><div class="customer-appointment__service">{{ $appointment['service'] }}</div><div class="customer-appointment__date">{{ \Illuminate\Support\Carbon::parse($appointment['scheduled_at'])->locale('es')->translatedFormat('l, d \\d\\e F \\d\\e Y · h:i A') }}</div></div><div class="customer-appointment__side"><span class="customer-appointment__status customer-appointment__status--{{ $appointment['status'] }}">{{ $statusLabels[$appointment['status']] ?? $appointment['status'] }}</span>@if($appointment['can_cancel'])<form method="POST" action="{{ route('shop.customer-appointments.cancel', $appointment['id']) }}">@csrf<button type="button" class="action customer-appointment__cancel" data-cancel-appointment data-cancel-details="{{ $appointment['service'] }} · {{ \Illuminate\Support\Carbon::parse($appointment['scheduled_at'])->locale('es')->translatedFormat('l, d \\d\\e F \\d\\e Y · h:i A') }}">Cancelar cita</button></form>@endif</div></article>
            @empty
                <p class="note">Aún no tienes citas registradas.</p>
            @endforelse
        </div>
    </section>
</section>

<dialog id="customer-cancel-modal" class="customer-cancel-modal"><div class="customer-cancel-modal__body"><div class="eyebrow">Cancelar reserva</div><h2>¿Cancelar esta cita?</h2><p>Esta acción liberará el cupo para que otra persona pueda reservarlo.</p><div id="customer-cancel-details" class="customer-cancel-modal__details"></div><div class="customer-cancel-modal__actions"><button type="button" class="action action--soft" id="customer-cancel-back">Volver</button><button type="button" class="action customer-cancel-modal__confirm" id="customer-cancel-confirm">Sí, cancelar cita</button></div></div></dialog>
@endsection

@push('scripts')
<script>
(() => {
    const modal = document.getElementById('customer-cancel-modal');
    const details = document.getElementById('customer-cancel-details');
    let form = null;

    document.querySelectorAll('[data-cancel-appointment]').forEach((button) => button.addEventListener('click', () => {
        form = button.closest('form');
        details.textContent = button.dataset.cancelDetails || '';
        modal.showModal();
    }));
    document.getElementById('customer-cancel-back').addEventListener('click', () => modal.close());
    document.getElementById('customer-cancel-confirm').addEventListener('click', () => {
        if (!form) return;
        modal.close();
        form.requestSubmit();
    });
})();
</script>
@endpush
