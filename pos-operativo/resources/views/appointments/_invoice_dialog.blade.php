<div id="appointment-invoice-{{ $appointment->id }}" class="appointment-invoice-modal" role="dialog" aria-modal="true" aria-labelledby="appointment-invoice-title-{{ $appointment->id }}">
    <a class="appointment-invoice-modal__backdrop" href="#" aria-label="Cerrar confirmación de factura"></a>
    <div class="appointment-invoice-modal__card">
        <h2 id="appointment-invoice-title-{{ $appointment->id }}" class="text-lg font-bold">Facturar cita</h2>
        <p class="mt-2 text-sm text-base-content/70">¿Confirmas que deseas facturar la cita de {{ $appointment->customerDisplayName() }}?</p>
        <form action="{{ route('appointments.invoice', $appointment) }}" method="POST" target="_blank" rel="noopener" class="appointment-invoice-form mt-5 space-y-4">
            @csrf
            <p class="appointment-invoice-error hidden rounded-lg border border-error/40 bg-error/10 px-3 py-2 text-sm text-error" role="alert"></p>
            <label class="form-control w-full">
                <span class="label-text font-semibold">Método de pago</span>
                <select name="payment_method" class="select select-bordered mt-1 w-full" required>
                    <option value="cash">Efectivo</option>
                    <option value="card">Tarjeta</option>
                    <option value="transfer">Transferencia</option>
                    <option value="other">Otro</option>
                    <option value="credit">Crédito</option>
                </select>
            </label>
            <div class="flex justify-end gap-2">
                <a href="#" class="btn btn-ghost">Cancelar</a>
                <button class="btn btn-success" type="submit">Confirmar y facturar</button>
            </div>
        </form>
        <div class="appointment-invoice-result hidden mt-5 space-y-3">
            <p role="status">Factura registrada. Si el ticket no se abrió, puedes abrirlo aquí.</p>
            <div class="flex flex-wrap justify-end gap-2">
                <a href="{{ request()->fullUrl() }}" class="btn btn-ghost">Actualizar vista</a>
                <a class="appointment-ticket-link btn btn-primary" target="_blank" rel="noopener">Abrir ticket</a>
            </div>
        </div>
    </div>
</div>

@once
    <script>
        (() => {
            if (document.documentElement.dataset.appointmentInvoiceBound) return;
            document.documentElement.dataset.appointmentInvoiceBound = 'true';

            document.addEventListener('submit', async (event) => {
                const form = event.target.closest('.appointment-invoice-form');
                if (!form) return;

                event.preventDefault();
                if (form.dataset.submitting === 'true') return;

                const error = form.querySelector('.appointment-invoice-error');
                const submit = form.querySelector('[type="submit"]');
                const result = form.nextElementSibling;
                let ticketWindow;
                try {
                    ticketWindow = window.open('', '_blank');
                    if (ticketWindow) ticketWindow.opener = null;
                } catch {
                    ticketWindow = null;
                }
                form.dataset.submitting = 'true';
                submit.disabled = true;
                error.textContent = '';
                error.classList.add('hidden');

                let ticketUrl;
                try {
                    const response = await fetch(form.action, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': form.querySelector('[name="_token"]').value,
                        },
                        body: new FormData(form),
                    });
                    const payload = await response.json();
                    if (!response.ok) throw new Error(payload.message || 'No fue posible facturar la cita.');

                    ticketUrl = payload.ticket_url;
                    if (!ticketUrl) throw new Error('El servidor no devolvió el enlace del ticket.');
                } catch (exception) {
                    ticketWindow?.close();
                    error.textContent = exception.message || 'No fue posible facturar la cita.';
                    error.classList.remove('hidden');
                    return;
                } finally {
                    form.dataset.submitting = 'false';
                    submit.disabled = false;
                }

                result.querySelector('.appointment-ticket-link').href = ticketUrl;
                form.classList.add('hidden');
                result.classList.remove('hidden');

                if (ticketWindow && !ticketWindow.closed) {
                    try {
                        ticketWindow.location.replace(ticketUrl);
                    } catch {
                        ticketWindow.close();
                        return;
                    }

                    history.replaceState(history.state, '', window.location.pathname + window.location.search);
                    window.location.reload();
                }
            });
        })();
    </script>
@endonce
