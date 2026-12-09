<?php

namespace Tests\Feature;

use App\Models\CashRegisterSession;
use App\Models\Branch;
use App\Models\Company;
use App\Models\JournalEntry;
use App\Models\Payment;
use App\Models\Sale;
use App\Models\User;
use App\Services\CashRegisterService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CashRegisterTest extends TestCase
{
    use RefreshDatabase;

    public function test_open_cash_register(): void
    {
        $this->seed();
        $user = User::where('email', 'cashier@pos.test')->first();
        $this->actingAs($user);

        $response = $this->post(route('cash-register.open'), [
            'branch_id' => $user->branch_id,
            'opening_amount' => 20,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseCount('cash_register_sessions', 1);
    }

    public function test_cash_register_only_lists_branches_from_the_users_company(): void
    {
        $this->seed();
        $user = User::where('email', 'admin@pos.test')->firstOrFail();

        $otherCompany = Company::query()->create([
            'name' => 'Empresa que no debe verse en caja',
            'status' => Company::STATUS_ACTIVE,
        ]);
        Branch::withoutGlobalScopes()->create([
            'company_id' => $otherCompany->id,
            'name' => 'Sucursal externa no permitida',
            'code' => 'EXT-CAJA',
        ]);

        $this->actingAs($user)
            ->get(route('cash-register.index'))
            ->assertOk()
            ->assertDontSee('Sucursal externa no permitida');
    }

    public function test_pos_admin_can_review_cashiers_sessions_across_company_branches(): void
    {
        $this->seed();
        $admin = User::where('email', 'admin@pos.test')->firstOrFail();
        $cashier = User::where('email', 'cashier@pos.test')->firstOrFail();
        $branch = Branch::query()->create([
            'company_id' => $admin->company_id,
            'name' => 'Sucursal caja secundaria',
            'code' => 'CAJA-02',
        ]);
        $externalCompany = Company::query()->create(['name' => 'Empresa externa', 'status' => Company::STATUS_ACTIVE]);
        $externalBranch = Branch::query()->create([
            'company_id' => $externalCompany->id,
            'name' => 'Sucursal caja externa',
            'code' => 'CAJA-EXT',
        ]);
        $externalCashier = User::factory()->create([
            'company_id' => $externalCompany->id,
            'branch_id' => $externalBranch->id,
            'name' => 'Cajero externo',
        ]);

        $cash = app(CashRegisterService::class);
        $open = $cash->open($cashier->branch_id, $cashier->id, 200);
        $cash->recordSystemMovement($open, $cashier->id, 'IN', 80, 'sale_cash', 'Venta en efectivo');
        $cash->recordSystemMovement($open, $cashier->id, 'OUT', 20, 'cash_withdrawal', 'Retiro');
        $closed = $cash->close($cash->open($branch->id, $cashier->id, 100), 90, 'Faltaron diez al contar.');
        $cash->open($externalBranch->id, $externalCashier->id, 700);

        $this->actingAs($admin)->get(route('cash-register.index'))
            ->assertOk()->assertSee('Cajas de la empresa');
        $this->get(route('cash-register.overview'))
            ->assertOk()
            ->assertViewHas('sessions', fn ($sessions) => $sessions->pluck('id')->all() === [$open->id, $closed->id])
            ->assertSee($cashier->name)
            ->assertSee($branch->name)
            ->assertSee('$260.00')
            ->assertSee('$90.00')
            ->assertSee('Faltaron diez al contar.')
            ->assertDontSee('Cajero externo')
            ->assertDontSee('Sucursal caja externa');
        $this->get(route('cash-register.overview', ['status' => 'closed', 'branch_id' => $branch->id, 'user_id' => $cashier->id]))
            ->assertOk()->assertViewHas('sessions', fn ($sessions) => $sessions->pluck('id')->all() === [$closed->id]);
        $this->get(route('cash-register.overview', ['branch_id' => $externalBranch->id, 'user_id' => $externalCashier->id]))
            ->assertOk()->assertViewHas('sessions', fn ($sessions) => $sessions->isEmpty());
        $this->actingAs($cashier)->get(route('cash-register.overview'))->assertForbidden();
        $this->get(route('cash-register.index'))->assertOk()->assertDontSee('Cajas de la empresa');
    }

    public function test_cash_register_can_be_closed_with_zero_counted(): void
    {
        $this->seed();
        $user = User::where('email', 'admin@pos.test')->firstOrFail();
        $session = app(CashRegisterService::class)->open($user->branch_id, $user->id, 0);

        $this->actingAs($user)->post(route('cash-register.close'), [
            'branch_id' => $user->branch_id,
            'closing_amount' => '0',
        ])->assertSessionHasNoErrors()->assertSessionHas('status', 'Caja cerrada.');

        $this->assertSame('closed', $session->fresh()->status);
        $this->assertDatabaseCount('journal_entries', 0);
    }

    public function test_cash_sale_is_counted_once_in_the_expected_closing_amount(): void
    {
        $this->seed();
        $user = User::where('email', 'cashier@pos.test')->firstOrFail();
        $cash = app(CashRegisterService::class);
        $session = $cash->open($user->branch_id, $user->id, 100);

        $sale = Sale::query()->create([
            'company_id' => $user->company_id,
            'branch_id' => $user->branch_id,
            'user_id' => $user->id,
            'cash_register_session_id' => $session->id,
            'sale_number' => 900001,
            'status' => Sale::STATUS_PAID,
            'order_source' => Sale::SOURCE_POS,
            'subtotal' => 50,
            'discount_total' => 0,
            'tax_total' => 0,
            'shipping_total' => 0,
            'coupon_discount_total' => 0,
            'total' => 50,
            'paid_total' => 50,
            'change_total' => 0,
            'currency' => 'COP',
            'sold_at' => now(),
        ]);
        Payment::query()->create([
            'company_id' => $user->company_id,
            'sale_id' => $sale->id,
            'method' => 'cash',
            'amount' => 50,
            'paid_at' => now(),
        ]);
        $cash->recordSystemMovement(
            session: $session,
            userId: $user->id,
            type: 'IN',
            amount: 50,
            category: 'sale_cash',
            reason: 'Venta de prueba',
            sourceType: Sale::class,
            sourceId: $sale->id,
        );

        $closed = $cash->close($session, 150);

        $this->assertSame('closed', $closed->status);
        $this->assertEquals(150.0, (float) $closed->expected_amount);
        $this->assertEquals(0.0, (float) $closed->difference);
    }

    public function test_cash_difference_requires_a_reason_and_is_audited_on_closing(): void
    {
        $this->seed();
        $user = User::where('email', 'cashier@pos.test')->firstOrFail();
        $session = CashRegisterSession::query()->create([
            'company_id' => $user->company_id,
            'branch_id' => $user->branch_id,
            'user_id' => $user->id,
            'opened_at' => now(),
            'opening_amount' => 100,
            'status' => 'open',
            'open_marker' => 1,
        ]);

        try {
            app(CashRegisterService::class)->close($session, 90);
            $this->fail('El cierre con diferencia debe exigir un motivo.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('difference_reason', $exception->errors());
        }

        $closed = app(CashRegisterService::class)->close($session, 90, 'Faltante identificado al contar billetes.');

        $this->assertEquals(-10.0, (float) $closed->difference);
        $this->assertSame('Faltante identificado al contar billetes.', $closed->difference_reason);
    }

    public function test_close_posts_balanced_cash_adjustments_once_and_updates_company_results(): void
    {
        $this->seed();
        $cashier = User::where('email', 'cashier@pos.test')->firstOrFail();
        $admin = User::where('email', 'admin@pos.test')->firstOrFail();
        $cash = app(CashRegisterService::class);
        $this->actingAs($cashier);
        $short = $cash->open($cashier->branch_id, $cashier->id, 100);

        $this->post(route('cash-register.close'), [
            'branch_id' => $cashier->branch_id,
            'closing_amount' => 90,
            'difference_reason' => 'Faltante de prueba',
        ])->assertSessionHasNoErrors();
        $this->post(route('cash-register.close'), [
            'branch_id' => $cashier->branch_id,
            'closing_amount' => 90,
            'difference_reason' => 'Faltante de prueba',
        ])->assertSessionHasErrors('cash_register');
        $this->assertDatabaseCount('journal_entries', 1);

        $over = $cash->open($cashier->branch_id, $cashier->id, 100);
        $this->post(route('cash-register.close'), [
            'branch_id' => $cashier->branch_id,
            'closing_amount' => 103,
            'difference_reason' => 'Sobrante de prueba',
        ])->assertSessionHasNoErrors();

        $entries = JournalEntry::with('lines.account')->get()->keyBy('entry_number');
        $this->assertCount(2, $entries);
        $this->assertSame($cashier->company_id, $entries["AC-{$short->id}"]->company_id);
        $this->assertSame($cashier->id, $entries["AC-{$short->id}"]->user_id);
        $shortLines = $entries["AC-{$short->id}"]->lines->keyBy('account.code');
        $overLines = $entries["AC-{$over->id}"]->lines->keyBy('account.code');
        $this->assertSame('10.00', $shortLines['1105']->credit);
        $this->assertSame('10.00', $shortLines['53959901']->debit);
        $this->assertSame('3.00', $overLines['1105']->debit);
        $this->assertSame('3.00', $overLines['42959901']->credit);
        $this->assertDatabaseCount('cash_movements', 0);

        $date = now()->toDateString();
        $this->actingAs($admin)->get(route('accounting.income-statement', ['from' => $date, 'to' => $date]))
            ->assertOk()
            ->assertViewHas('totalIncome', 3.0)
            ->assertViewHas('totalExpense', 10.0)
            ->assertViewHas('netIncome', -7.0);
    }

    public function test_failed_cash_adjustment_keeps_session_open(): void
    {
        $this->seed();
        $cashier = User::where('email', 'cashier@pos.test')->firstOrFail();
        $this->actingAs($cashier);
        \App\Models\AccountingAccount::where('code', '1105')->update(['is_active' => false]);
        $session = app(CashRegisterService::class)->open($cashier->branch_id, $cashier->id, 100);

        $this->post(route('cash-register.close'), [
            'branch_id' => $cashier->branch_id,
            'closing_amount' => 90,
            'difference_reason' => 'Faltante de prueba',
        ])->assertSessionHasErrors('cash_register');

        $this->assertSame('open', $session->fresh()->status);
        $this->assertDatabaseCount('journal_entries', 0);
    }
}
