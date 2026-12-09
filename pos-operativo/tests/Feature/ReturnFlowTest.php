<?php

namespace Tests\Feature;

use App\Models\CashRegisterSession;
use App\Models\Customer;
use App\Models\Inventory;
use App\Models\JournalEntry;
use App\Models\Product;
use App\Models\ProductKitItem;
use App\Models\ReturnModel;
use App\Models\Sale;
use App\Models\Tax;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReturnFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_return_of_kit_restocks_component_inventory(): void
    {
        $this->seed();

        $cashier = User::where('email', 'cashier@pos.test')->first();
        $supervisor = User::where('email', 'supervisor@pos.test')->first();
        $customerId = Customer::where('document', '222222222222')->value('id');

        CashRegisterSession::create([
            'branch_id' => $cashier->branch_id,
            'user_id' => $cashier->id,
            'opened_at' => now(),
            'opening_amount' => 50,
            'status' => 'open',
        ]);

        $component = Product::create([
            'name' => 'Componente retorno kit',
            'sku' => 'COMP-RET-KIT',
            'unit' => 'unit',
            'product_type' => Product::TYPE_SIMPLE,
            'cost_price' => 2,
            'sale_price' => 4,
            'is_active' => true,
        ]);

        $kit = Product::create([
            'name' => 'Kit retorno',
            'sku' => 'KIT-RET',
            'unit' => 'unit',
            'product_type' => Product::TYPE_KIT,
            'cost_price' => 0,
            'sale_price' => 30,
            'is_active' => true,
        ]);

        ProductKitItem::create([
            'kit_product_id' => $kit->id,
            'component_product_id' => $component->id,
            'quantity' => 3,
        ]);

        Inventory::updateOrCreate(
            ['branch_id' => $cashier->branch_id, 'product_id' => $component->id],
            ['stock' => 20, 'min_stock' => 0]
        );

        $this->actingAs($cashier);
        $saleResponse = $this->post(route('pos.checkout'), [
            'branch_id' => $cashier->branch_id,
            'customer_id' => $customerId,
            'items' => [
                [
                    'product_id' => $kit->id,
                    'quantity' => 2,
                    'unit_price' => 30,
                ],
            ],
            'payments' => [
                [
                    'method' => 'cash',
                    'amount' => 60,
                ],
            ],
        ]);
        $saleResponse->assertRedirect();

        $sale = Sale::latest('id')->first();
        $this->assertNotNull($sale);

        $stockAfterSale = Inventory::where('branch_id', $cashier->branch_id)
            ->where('product_id', $component->id)
            ->value('stock');
        $this->assertEquals(14.000, (float) $stockAfterSale);

        $this->actingAs($supervisor);
        $this->get(route('returns.create'))->assertOk()->assertSee('Buscar venta');
        $this->get(route('returns.create', ['sale_id' => $sale->id]))
            ->assertOk()
            ->assertSee('Kit retorno')
            ->assertSee('Disponible: 2.000');
        $returnResponse = $this->post(route('returns.store'), [
            'sale_id' => $sale->id,
            'reason' => 'Prueba devolucion kit',
            'items' => [
                [
                    'product_id' => $kit->id,
                    'quantity' => 1,
                ],
            ],
        ]);
        $returnResponse->assertRedirect();
        $this->assertGreaterThanOrEqual(2, JournalEntry::count());
        $this->assertDatabaseHas('cash_movements', [
            'cash_register_session_id' => $sale->cash_register_session_id,
            'type' => 'OUT',
            'category' => 'refund_cash',
            'amount' => 30,
        ]);

        $stockAfterReturn = Inventory::where('branch_id', $cashier->branch_id)
            ->where('product_id', $component->id)
            ->value('stock');

        $this->assertEquals(17.000, (float) $stockAfterReturn);
    }

    public function test_cannot_return_more_than_sold_across_multiple_returns(): void
    {
        $this->seed();

        $cashier = User::where('email', 'cashier@pos.test')->first();
        $supervisor = User::where('email', 'supervisor@pos.test')->first();
        $customerId = Customer::where('document', '222222222222')->value('id');

        CashRegisterSession::create([
            'branch_id' => $cashier->branch_id,
            'user_id' => $cashier->id,
            'opened_at' => now(),
            'opening_amount' => 50,
            'status' => 'open',
        ]);

        $simple = Product::create([
            'name' => 'Simple retorno parcial',
            'sku' => 'SIMPLE-RET-PARC',
            'unit' => 'unit',
            'product_type' => Product::TYPE_SIMPLE,
            'cost_price' => 1,
            'sale_price' => 3,
            'is_active' => true,
        ]);

        Inventory::updateOrCreate(
            ['branch_id' => $cashier->branch_id, 'product_id' => $simple->id],
            ['stock' => 20, 'min_stock' => 0]
        );

        $this->actingAs($cashier);
        $saleResponse = $this->post(route('pos.checkout'), [
            'branch_id' => $cashier->branch_id,
            'customer_id' => $customerId,
            'items' => [
                [
                    'product_id' => $simple->id,
                    'quantity' => 2,
                    'unit_price' => 3,
                ],
            ],
            'payments' => [
                [
                    'method' => 'cash',
                    'amount' => 6,
                ],
            ],
        ]);
        $saleResponse->assertSessionHasNoErrors();
        $saleResponse->assertRedirect();
        $sale = Sale::latest('id')->first();
        $this->assertNotNull($sale);

        $this->actingAs($supervisor);
        $firstReturn = $this->post(route('returns.store'), [
            'sale_id' => $sale->id,
            'reason' => 'Primera parcial',
            'items' => [
                [
                    'product_id' => $simple->id,
                    'quantity' => 1,
                ],
            ],
        ]);
        $firstReturn->assertSessionHasNoErrors();
        $firstReturn->assertRedirect();

        $secondReturn = $this->post(route('returns.store'), [
            'sale_id' => $sale->id,
            'reason' => 'Intento excedido',
            'items' => [
                [
                    'product_id' => $simple->id,
                    'quantity' => 2,
                ],
            ],
        ]);

        $secondReturn->assertSessionHasErrors('items');
    }

    public function test_discounted_returns_reduce_receivables_before_refunding_and_reports_show_net_amounts(): void
    {
        $this->seed();
        $user = User::query()->where('email', 'admin@pos.test')->firstOrFail();
        $this->actingAs($user);
        $customer = Customer::query()->where('document', '222222222222')->firstOrFail();
        $tax = Tax::query()->create(['name' => 'IVA devoluciones QA', 'rate' => 19, 'is_active' => true]);
        $product = Product::query()->findOrFail(1);
        $product->update(['tax_id' => $tax->id, 'cost_price' => 30000]);
        $inventory = Inventory::query()->where('branch_id', $user->branch_id)->where('product_id', $product->id)->firstOrFail();
        $initialStock = (float) $inventory->stock;
        $session = CashRegisterSession::query()->create([
            'branch_id' => $user->branch_id,
            'user_id' => $user->id,
            'opened_at' => now(),
            'opening_amount' => 0,
            'status' => 'open',
        ]);

        $this->post(route('pos.checkout'), [
            'branch_id' => $user->branch_id,
            'customer_id' => $customer->id,
            'items' => [['product_id' => $product->id, 'quantity' => 2, 'unit_price' => 50000]],
            'global_discount' => 10000,
            'payments' => [['method' => 'cash', 'amount' => 50000], ['method' => 'credit', 'amount' => 59000]],
        ])->assertRedirect()->assertSessionHasNoErrors();
        $sale = Sale::query()->firstOrFail();
        $this->assertEquals(109000, (float) $sale->total);
        $session->update(['status' => 'closed']);
        $payload = [
            'sale_id' => $sale->id,
            'refund_method' => 'cash',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ];

        $this->post(route('returns.store'), $payload)->assertRedirect()->assertSessionHasNoErrors();
        $first = ReturnModel::query()->firstOrFail();
        $this->assertEquals(54500, (float) $first->total);
        $this->assertEquals(54500, (float) $first->credit_amount);
        $this->assertEquals(4500, $sale->refresh()->outstandingAmount());
        $this->assertDatabaseMissing('cash_movements', ['category' => 'refund_cash']);
        $this->post(route('accounting.receivables.collect', $sale), ['amount' => 4500.01, 'method' => 'transfer'])
            ->assertSessionHasErrors('amount');
        $this->post(route('returns.store'), $payload)->assertSessionHasErrors('cash_register');
        $this->assertDatabaseCount('returns', 1);
        $session->update(['status' => 'open']);

        $this->post(route('returns.store'), $payload)->assertRedirect()->assertSessionHasNoErrors();
        $final = ReturnModel::query()->latest('id')->firstOrFail();
        $this->get(route('returns.show', $final))->assertOk()->assertSee('Dinero reintegrado')->assertSee('50,000.00');
        $this->assertEquals(54500, (float) $final->total);
        $this->assertEquals(4500, (float) $final->credit_amount);
        $this->assertEquals(50000, $final->refundAmount());
        $this->assertEquals(0, $sale->refresh()->outstandingAmount());
        $this->assertSame(Sale::STATUS_PAID, $sale->status);
        $this->assertEquals($initialStock, (float) $inventory->refresh()->stock);
        $this->assertDatabaseHas('cash_movements', ['category' => 'refund_cash', 'amount' => 50000]);
        $lines = JournalEntry::query()->where('entry_number', 'like', 'DV-%')->latest('id')->firstOrFail()
            ->lines()->with('account')->get()->keyBy('account.code');
        $this->assertEquals(4500, (float) $lines['1305']->credit);
        $this->assertEquals(50000, (float) $lines['1105']->credit);
        $this->assertEquals(9500, (float) $lines['2408']->debit);
        $this->assertEquals(45000, (float) $lines['4135']->debit);
        $this->get(route('reports.index'))->assertOk()->assertViewHasAll([
            'salesTotal' => 109000.0,
            'returnsTotal' => 109000.0,
            'collectionsTotal' => 50000.0,
            'refundTotal' => 50000.0,
        ])->assertSee('Ventas netas')->assertSee('Recaudo neto');
        $sale->update(['sold_at' => now()->subDay()]);
        $this->get(route('reports.index', ['from' => now()->toDateString(), 'to' => now()->toDateString()]))
            ->assertOk()->assertViewHasAll(['salesTotal' => 0.0, 'returnsTotal' => 109000.0]);
    }
}
