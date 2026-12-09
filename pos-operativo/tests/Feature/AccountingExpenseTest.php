<?php

namespace Tests\Feature;

use App\Models\AccountingAccount;
use App\Models\CashRegisterSession;
use App\Models\Customer;
use App\Models\ExpensePayable;
use App\Models\JournalEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountingExpenseTest extends TestCase
{
    use RefreshDatabase;

    public function test_cash_expense_creates_journal_entry_and_cash_movement(): void
    {
        $this->seed();
        $user = User::where('email', 'admin@pos.test')->firstOrFail();
        $expenseAccount = AccountingAccount::where('code', '5135')->firstOrFail();

        CashRegisterSession::query()->create([
            'branch_id' => $user->branch_id,
            'user_id' => $user->id,
            'opened_at' => now(),
            'opening_amount' => 50,
            'status' => 'open',
        ]);

        $response = $this->actingAs($user)->post(route('accounting.expenses.store'), [
            'expense_date' => now()->toDateString(),
            'expense_account_id' => $expenseAccount->id,
            'payment_method' => 'cash',
            'branch_id' => $user->branch_id,
            'amount' => 25.40,
            'description' => 'Pago servicio internet',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseCount('journal_entries', 1);
        $this->assertDatabaseCount('journal_entry_lines', 2);
        $this->assertDatabaseHas('cash_movements', [
            'type' => 'OUT',
            'amount' => 25.40,
            'user_id' => $user->id,
            'branch_id' => $user->branch_id,
            'reason' => 'Gasto: Pago servicio internet',
        ]);
    }

    public function test_cash_expense_requires_open_cash_register_session(): void
    {
        $this->seed();
        $user = User::where('email', 'admin@pos.test')->firstOrFail();
        $expenseAccount = AccountingAccount::where('code', '5135')->firstOrFail();

        $response = $this->from(route('accounting.expenses.create'))
            ->actingAs($user)
            ->post(route('accounting.expenses.store'), [
                'expense_date' => now()->toDateString(),
                'expense_account_id' => $expenseAccount->id,
                'payment_method' => 'cash',
                'branch_id' => $user->branch_id,
                'amount' => 10.00,
                'description' => 'Papeleria',
            ]);

        $response->assertRedirect(route('accounting.expenses.create'));
        $response->assertSessionHasErrors('expense');
        $this->assertDatabaseCount('journal_entries', 0);
        $this->assertDatabaseCount('cash_movements', 0);
    }

    public function test_credit_expense_can_be_settled_and_payment_voided_without_posting_the_expense_again(): void
    {
        $this->seed();
        $user = User::where('email', 'admin@pos.test')->firstOrFail();
        $this->actingAs($user);
        $supplier = Customer::query()->create([
            'name' => 'Proveedor de servicios QA',
            'contact_type' => Customer::TYPE_SUPPLIER,
            'is_active' => true,
        ]);
        $services = AccountingAccount::query()->where('code', '5135')->firstOrFail();
        $data = [
            'expense_date' => now()->toDateString(),
            'expense_account_id' => $services->id,
            'payment_method' => 'credit',
            'branch_id' => $user->branch_id,
            'amount' => 30000,
            'description' => 'Servicio de prueba a crédito',
        ];

        $this->post(route('accounting.expenses.store'), $data)->assertSessionHasErrors('supplier_id');
        $this->assertDatabaseCount('journal_entries', 0);
        $this->get(route('accounting.expenses.create'))->assertOk()->assertSee($supplier->name);
        $this->post(route('accounting.expenses.store'), $data + ['supplier_id' => $supplier->id])
            ->assertRedirect()->assertSessionHasNoErrors();
        $expense = ExpensePayable::query()->firstOrFail();
        $this->assertSame($supplier->id, $expense->supplier_id);
        $this->assertEquals(30000, (float) $expense->amount);
        $this->assertDatabaseHas('journal_entry_lines', [
            'journal_entry_id' => $expense->journal_entry_id,
            'accounting_account_id' => $services->id,
            'debit' => 30000,
        ]);
        $this->get(route('accounting.payables.index'))->assertOk()->assertSee($supplier->name)->assertSee('30,000.00');
        $pay = route('accounting.payables.expenses.pay', $expense);

        $this->post($pay, ['amount' => 30000.01, 'method' => 'transfer'])->assertSessionHasErrors('amount');
        $this->post($pay, ['amount' => 10000, 'method' => 'cash'])->assertSessionHasErrors('amount');
        $this->assertDatabaseCount('journal_entries', 1);
        $this->assertDatabaseCount('expense_payments', 0);

        $this->post($pay, ['amount' => 12000, 'method' => 'transfer', 'reference' => 'QA-TRANSFER'])
            ->assertRedirect(route('accounting.payables.index'))->assertSessionHasNoErrors();
        $this->get(route('accounting.payables.index'))->assertOk()->assertSee('18,000.00')->assertSee('QA-TRANSFER');
        CashRegisterSession::query()->create([
            'branch_id' => $user->branch_id, 'user_id' => $user->id,
            'opened_at' => now(), 'opening_amount' => 20000, 'status' => 'open',
        ]);
        $this->post($pay, ['amount' => 18000, 'method' => 'cash'])
            ->assertRedirect(route('accounting.payables.index'))->assertSessionHasNoErrors();
        $this->assertEquals(30000, (float) $expense->activePayments()->sum('amount'));
        $this->get(route('accounting.payables.index'))->assertOk()->assertSee('Pagado')->assertSee($supplier->name);
        $this->assertDatabaseHas('cash_movements', ['type' => 'OUT', 'category' => 'payable_cash', 'amount' => 18000]);

        $payment = $expense->payments()->where('method', 'cash')->firstOrFail();
        $void = route('accounting.payables.expenses.payments.void', [$expense, $payment]);
        $this->post($void, ['reason' => 'Reversión de prueba'])
            ->assertRedirect(route('accounting.payables.index'))->assertSessionHasNoErrors();
        $this->post($void)->assertSessionHasErrors('reason');
        $this->assertEquals(12000, (float) $expense->activePayments()->sum('amount'));
        $this->assertDatabaseHas('cash_movements', ['type' => 'IN', 'category' => 'payable_cash_reversal', 'amount' => 18000]);
        $this->get(route('accounting.payables.index'))->assertOk()->assertSee('18,000.00')->assertSee('Anulado');
        $this->assertDatabaseCount('journal_entries', 4);
        $this->assertSame(1, $services->lines()->count());

        $payableAccount = AccountingAccount::query()->where('code', '2205')->firstOrFail();
        $bankPayment = $expense->payments()->where('method', 'transfer')->firstOrFail();
        $this->assertDatabaseHas('journal_entry_lines', [
            'journal_entry_id' => $bankPayment->journal_entry_id,
            'accounting_account_id' => $payableAccount->id,
            'debit' => 12000,
        ]);
        $this->assertDatabaseHas('journal_entry_lines', [
            'journal_entry_id' => $payment->refresh()->reversal_entry_id,
            'accounting_account_id' => $payableAccount->id,
            'credit' => 18000,
        ]);
        $this->assertDatabaseHas('journal_entries', ['id' => $payment->reversal_entry_id, 'status' => 'posted']);
    }
}
