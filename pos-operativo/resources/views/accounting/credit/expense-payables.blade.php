<section class="panel mt-6" aria-labelledby="expense-payables-heading">
    <div class="panel-body">
        <h2 id="expense-payables-heading" class="mb-3 font-semibold">Gastos a crédito</h2>
        <div class="grid gap-3">
            @forelse ($expensePayables as $expense)
                @php($balance = round((float) $expense->amount - (float) $expense->paid_total, 2))
                <article class="surface-muted grid gap-3 rounded-xl p-4 lg:grid-cols-2">
                    <div>
                        <a href="{{ route('accounting.entries.show', $expense->journalEntry) }}" class="font-semibold link">
                            {{ $expense->journalEntry->description }}
                        </a>
                        <p class="text-sm">{{ $expense->supplier->name }} · {{ $expense->branch->name }}</p>
                        <p class="text-xs text-base-content/60">
                            {{ $expense->journalEntry->entry_number }} · {{ $expense->journalEntry->entry_date->format('d/m/Y') }}
                        </p>
                        <dl class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-sm">
                            <div><dt class="inline text-base-content/60">Total</dt> <dd class="inline">${{ number_format($expense->amount, 2) }}</dd></div>
                            <div><dt class="inline text-base-content/60">Pagado</dt> <dd class="inline">${{ number_format((float) $expense->paid_total, 2) }}</dd></div>
                            <div><dt class="inline text-base-content/60">Saldo</dt> <dd class="inline font-semibold">${{ number_format($balance, 2) }}</dd></div>
                        </dl>
                    </div>
                    <div>
                        @if ($balance > 0)
                            <form method="POST" action="{{ route('accounting.payables.expenses.pay', $expense) }}" class="flex flex-wrap items-end gap-2">
                                @csrf
                                <label class="text-xs">Monto
                                    <input name="amount" type="number" step="0.01" min="0.01" max="{{ number_format($balance, 2, '.', '') }}"
                                        class="input input-bordered input-sm block w-28" required>
                                </label>
                                <label class="text-xs">Método
                                    <select name="method" class="select select-bordered select-sm block">
                                        <option value="transfer">Transferencia</option>
                                        <option value="cash">Efectivo</option>
                                    </select>
                                </label>
                                <label class="text-xs">Referencia
                                    <input name="reference" maxlength="100" class="input input-bordered input-sm block w-32">
                                </label>
                                <button class="btn btn-primary btn-sm">Registrar pago</button>
                            </form>
                        @else
                            <span class="badge badge-success">Pagado</span>
                        @endif
                        @if ($expense->payments->isNotEmpty())
                            <ul class="mt-3 space-y-2 text-sm">
                                @foreach ($expense->payments as $payment)
                                    <li class="flex flex-wrap items-center gap-2">
                                        <a class="link" href="{{ route('accounting.entries.show', $payment->journal_entry_id) }}">
                                            {{ $payment->paid_at->format('d/m/Y H:i') }} · {{ \App\Models\Payment::methodLabel($payment->method) }} · ${{ number_format($payment->amount, 2) }}
                                        </a>
                                        @if ($payment->reference)
                                            <span>{{ $payment->reference }}</span>
                                        @endif
                                        @if ($payment->voided_at)
                                            <a class="badge badge-error" href="{{ route('accounting.entries.show', $payment->reversal_entry_id) }}">Anulado</a>
                                        @else
                                            <form method="POST" action="{{ route('accounting.payables.expenses.payments.void', [$expense, $payment]) }}">
                                                @csrf
                                                <button type="submit" class="btn btn-outline btn-xs" data-confirm="¿Anular este pago del gasto?">Anular</button>
                                            </form>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                </article>
            @empty
                <p class="text-sm text-base-content/60">Todavía no hay gastos a crédito registrados.</p>
            @endforelse
        </div>
        <div class="mt-4">{{ $expensePayables->links() }}</div>
    </div>
</section>
