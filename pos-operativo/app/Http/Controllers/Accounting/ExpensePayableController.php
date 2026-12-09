<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Http\Requests\PayablePaymentRequest;
use App\Http\Requests\VoidCreditPaymentRequest;
use App\Models\CashRegisterSession;
use App\Models\ExpensePayable;
use App\Models\ExpensePayment;
use App\Services\AccountingPostingService;
use App\Services\CashRegisterService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ExpensePayableController extends Controller
{
    public function pay(PayablePaymentRequest $request, ExpensePayable $expense, AccountingPostingService $posting)
    {
        DB::transaction(function () use ($request, $expense, $posting): void {
            $expense = ExpensePayable::query()->lockForUpdate()->findOrFail($expense->id);
            $amount = round((float) $request->validated('amount'), 2);
            $balance = round((float) $expense->amount - (float) $expense->activePayments()->sum('amount'), 2);

            if ($amount > $balance) {
                throw ValidationException::withMessages(['amount' => 'El pago supera el saldo pendiente del gasto.']);
            }

            $method = $request->validated('method');
            $userId = $request->user()->id;
            $entry = $posting->postExpensePayment($expense, $method, $amount, $userId);
            $payment = $expense->payments()->create([
                'company_id' => $expense->company_id,
                'journal_entry_id' => $entry->id,
                'method' => $method,
                'amount' => $amount,
                'reference' => $request->validated('reference'),
                'paid_at' => now(),
            ]);

            $this->recordCash($expense, $payment, $userId, false);
        });

        return redirect()->route('accounting.payables.index')->with('status', 'Pago de gasto registrado.');
    }

    public function voidPayment(
        VoidCreditPaymentRequest $request,
        ExpensePayable $expense,
        ExpensePayment $payment,
        AccountingPostingService $posting,
    ) {
        DB::transaction(function () use ($request, $expense, $payment, $posting): void {
            $expense = ExpensePayable::query()->lockForUpdate()->findOrFail($expense->id);
            $payment = $expense->payments()->findOrFail($payment->id);
            if ($payment->voided_at !== null) {
                throw ValidationException::withMessages(['reason' => 'Este pago ya fue anulado.']);
            }

            $userId = $request->user()->id;
            $entry = $posting->postExpensePayment($expense, $payment->method, (float) $payment->amount, $userId, true);
            $payment->update([
                'reversal_entry_id' => $entry->id,
                'voided_at' => now(),
                'void_reason' => $request->validated('reason'),
            ]);
            $this->recordCash($expense, $payment, $userId, true);
        });

        return redirect()->route('accounting.payables.index')->with('status', 'Pago de gasto anulado.');
    }

    private function recordCash(ExpensePayable $expense, ExpensePayment $payment, int $userId, bool $reversal): void
    {
        if ($payment->method !== 'cash') {
            return;
        }

        $session = CashRegisterSession::query()
            ->where('branch_id', $expense->branch_id)
            ->where('user_id', $userId)
            ->where('status', 'open')
            ->first();
        if (! $session) {
            throw ValidationException::withMessages(['amount' => 'Abre caja en la sucursal del gasto para registrar este movimiento en efectivo.']);
        }

        app(CashRegisterService::class)->recordSystemMovement(
            session: $session,
            userId: $userId,
            type: $reversal ? 'IN' : 'OUT',
            amount: (float) $payment->amount,
            category: $reversal ? 'payable_cash_reversal' : 'payable_cash',
            reason: ($reversal ? 'Anulación pago de gasto ' : 'Pago de gasto ').$expense->journalEntry->entry_number,
            sourceType: ExpensePayment::class,
            sourceId: $payment->id,
        );
    }
}
