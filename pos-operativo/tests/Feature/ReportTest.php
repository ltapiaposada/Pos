<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Company;
use App\Models\Payment;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_general_report_loads_with_prefixed_tables(): void
    {
        $this->seed();
        $admin = User::query()->where('email', 'admin@pos.test')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('reports.index'))
            ->assertOk()
            ->assertSee('Reportes');
    }

    public function test_report_does_not_include_other_company_cashiers_or_payments(): void
    {
        $this->seed();
        $admin = User::query()->where('email', 'admin@pos.test')->firstOrFail();
        $company = Company::query()->create(['name' => 'Otra empresa', 'status' => Company::STATUS_ACTIVE]);
        $branch = Branch::query()->create(['company_id' => $company->id, 'name' => 'Sucursal externa', 'code' => 'EXT-REPORT']);
        $cashier = User::factory()->create(['company_id' => $company->id, 'branch_id' => $branch->id, 'name' => 'Cajero externo']);
        $sale = Sale::query()->create([
            'company_id' => $company->id, 'branch_id' => $branch->id, 'user_id' => $cashier->id,
            'sale_number' => 1, 'status' => Sale::STATUS_PAID, 'subtotal' => 50000, 'total' => 50000,
            'paid_total' => 50000, 'currency' => 'COP', 'sold_at' => now(),
        ]);
        Payment::query()->create([
            'company_id' => $company->id, 'sale_id' => $sale->id, 'method' => 'cash', 'amount' => 50000, 'paid_at' => now(),
        ]);

        $this->actingAs($admin)->get(route('reports.index'))
            ->assertOk()
            ->assertDontSee('Cajero externo')
            ->assertDontSee('50,000.00')
            ->assertViewHas('salesByPayment', fn ($payments) => $payments->isEmpty());
    }

    public function test_dashboard_and_reports_exclude_uninvoiced_web_orders(): void
    {
        $this->seed();
        $admin = User::query()->where('email', 'admin@pos.test')->firstOrFail();

        foreach ([40000, 25000, 10000] as $index => $amount) {
            $sale = Sale::query()->create([
                'company_id' => $admin->company_id, 'branch_id' => $admin->branch_id, 'user_id' => $admin->id,
                'sale_number' => $index + 1, 'status' => $index === 0 ? Sale::STATUS_PENDING : Sale::STATUS_PAID,
                'order_source' => $index === 1 ? Sale::SOURCE_POS : Sale::SOURCE_ECOMMERCE,
                'subtotal' => $amount, 'total' => $amount, 'paid_total' => $index === 0 ? 0 : $amount,
                'currency' => 'COP', 'sold_at' => now(), 'invoiced_at' => $index === 2 ? now() : null,
            ]);
            Payment::query()->create([
                'company_id' => $admin->company_id, 'sale_id' => $sale->id,
                'method' => $index === 0 ? 'contraentrega' : 'cash', 'amount' => $amount, 'paid_at' => now(),
            ]);
        }

        $this->actingAs($admin)->get(route('dashboard'))
            ->assertOk()->assertViewHasAll(['salesCount' => 2, 'salesTotal' => 35000.0]);

        $this->get(route('reports.index'))->assertOk()
            ->assertViewHas('salesByDay', fn ($rows) => (float) $rows->sum('total') === 35000.0)
            ->assertViewHas('salesByPayment', fn ($rows) => $rows->count() === 1
                && $rows->first()->method === 'cash'
                && (float) $rows->first()->total === 35000.0);
    }
}
