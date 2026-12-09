<?php

namespace Tests\Feature;

use App\Models\CashRegisterSession;
use App\Models\Customer;
use App\Models\Inventory;
use App\Models\JournalEntry;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Tax;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PurchaseFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_purchase_requires_at_least_one_product_with_a_clear_message(): void
    {
        $this->seed();
        $user = User::where('email', 'admin@pos.test')->firstOrFail();

        $this->actingAs($user)
            ->from(route('purchases.create'))
            ->post(route('purchases.store'), [
                'branch_id' => $user->branch_id,
                'supplier_name' => 'Proveedor sin productos',
                'payment_method' => 'credit',
                'paid_total' => 0,
                'items' => '[]',
            ])
            ->assertRedirect(route('purchases.create'))
            ->assertSessionHasErrors([
                'items' => 'Debes agregar al menos un producto a la factura de compra.',
            ]);

        $this->assertDatabaseCount('purchases', 0);
    }

    public function test_purchase_creates_records_updates_inventory_and_posts_accounting(): void
    {
        $this->seed();
        $user = User::where('email', 'admin@pos.test')->firstOrFail();
        $product = Product::query()->where('is_active', true)->firstOrFail();

        $initialStock = (float) Inventory::query()
            ->where('branch_id', $user->branch_id)
            ->where('product_id', $product->id)
            ->value('stock');

        $response = $this->actingAs($user)->post(route('purchases.store'), [
            'branch_id' => $user->branch_id,
            'supplier_name' => 'Proveedor Demo',
            'supplier_document' => '900123456',
            'invoice_number' => 'FAC-001',
            'payment_method' => 'cash',
            'paid_total' => 9999,
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 5,
                    'unit_cost' => 7.5,
                ],
            ],
        ]);

        $response->assertRedirect();
        $this->assertDatabaseCount('purchases', 1);
        $this->assertDatabaseCount('purchase_items', 1);
        $this->assertDatabaseCount('journal_entries', 1);

        $purchase = Purchase::query()->firstOrFail();
        $this->assertEquals('Proveedor Demo', $purchase->supplier_name);

        $updatedStock = (float) Inventory::query()
            ->where('branch_id', $user->branch_id)
            ->where('product_id', $product->id)
            ->value('stock');
        $this->assertEquals($initialStock + 5.0, $updatedStock);

        $entry = JournalEntry::query()->firstOrFail();
        $this->assertStringStartsWith('CP-', $entry->entry_number);
    }

    public function test_purchase_can_be_registered_on_credit(): void
    {
        $this->seed();
        $user = User::where('email', 'admin@pos.test')->firstOrFail();
        $product = Product::query()->where('is_active', true)->firstOrFail();

        $response = $this->actingAs($user)->post(route('purchases.store'), [
            'branch_id' => $user->branch_id,
            'supplier_name' => 'Proveedor Credito',
            'payment_method' => 'credit',
            'paid_total' => 0,
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 2,
                    'unit_cost' => 10,
                ],
            ],
        ]);

        $response->assertRedirect();
        $purchase = Purchase::query()->firstOrFail();

        $this->assertEquals(0.00, (float) $purchase->paid_total);
        $this->assertGreaterThan(0, (float) $purchase->balance_total);
    }

    #[DataProvider('purchaseTaxTreatments')]
    public function test_purchase_tax_treatment_flows_through_inventory_and_cost_of_sales(
        bool $recoverable, float $inventoryCost, float $unitCost
    ): void {
        $this->seed();
        $user = User::where('email', 'admin@pos.test')->firstOrFail();
        $this->actingAs($user);
        $tax = Tax::query()->create(['name' => 'IVA QA 19%', 'rate' => 19, 'is_active' => true]);
        $product = Product::query()->findOrFail(1);
        $product->update(['tax_id' => $tax->id]);
        $inventory = Inventory::query()->where('product_id', $product->id)
            ->where('branch_id', $user->branch_id)->firstOrFail();
        $inventory->update(['stock' => 0]);
        $this->post(route('purchases.store'), [
            'branch_id' => $user->branch_id,
            'supplier_name' => 'Proveedor QA IVA',
            'payment_method' => 'credit',
            'tax_is_recoverable' => $recoverable ? '1' : '0',
            'items' => [
                ['product_id' => $product->id, 'quantity' => 4, 'unit_cost' => 30000],
            ],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $purchase = Purchase::query()->firstOrFail();
        $this->assertSame($recoverable, $purchase->tax_is_recoverable);
        $this->assertEquals(22800, (float) $purchase->tax_total);
        $this->assertEquals(142800, (float) $purchase->balance_total);
        $this->assertEquals(4, (float) $inventory->refresh()->stock);
        $this->assertEquals($unitCost, (float) $product->refresh()->cost_price);
        $this->assertDatabaseHas('inventory_movements', [
            'product_id' => $product->id,
            'ref_type' => 'purchase',
            'ref_id' => $purchase->id,
            'cost_price' => $unitCost,
        ]);

        $purchaseLines = JournalEntry::query()->where('entry_number', 'like', 'CP-%')->firstOrFail()
            ->lines()->with('account')->get()->keyBy('account.code');
        $this->assertEquals($inventoryCost, (float) $purchaseLines['1435']->debit);
        $this->assertEquals(142800, (float) $purchaseLines['2205']->credit);
        $this->assertSame($recoverable, $purchaseLines->has('2408'));
        if ($recoverable) {
            $this->assertEquals(22800, (float) $purchaseLines['2408']->debit);
        }
        $this->get(route('purchases.create'))->assertOk()->assertViewHas(
            'productCatalog',
            fn ($catalog) => $catalog->firstWhere('id', $product->id)['unit_cost'] === 30000.0
        );

        CashRegisterSession::query()->create([
            'branch_id' => $user->branch_id,
            'user_id' => $user->id,
            'opened_at' => now(),
            'opening_amount' => 0,
            'status' => 'open',
        ]);
        $this->post(route('pos.checkout'), [
            'branch_id' => $user->branch_id,
            'customer_id' => Customer::query()->where('document', '222222222222')->value('id'),
            'items' => [['product_id' => $product->id, 'quantity' => 4, 'unit_price' => 50000]],
            'payments' => [['method' => 'credit', 'amount' => 238000]],
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertEquals(0, (float) $inventory->refresh()->stock);
        $saleLines = JournalEntry::query()->where('entry_number', 'like', 'VS-%')->firstOrFail()
            ->lines()->with('account')->get()->keyBy('account.code');
        $this->assertEquals($inventoryCost, (float) $saleLines['6135']->debit);
        $this->assertEquals($inventoryCost, (float) $saleLines['1435']->credit);
        $this->assertEquals(38000, (float) $saleLines['2408']->credit);
    }

    public static function purchaseTaxTreatments(): array
    {
        return [
            'IVA recuperable' => [true, 120000.0, 30000.0],
            'IVA no recuperable' => [false, 142800.0, 35700.0],
        ];
    }

    public function test_purchase_can_use_contact_as_supplier(): void
    {
        $this->seed();
        $user = User::where('email', 'admin@pos.test')->firstOrFail();
        $product = Product::query()->where('is_active', true)->firstOrFail();
        $contact = Customer::query()->create([
            'name' => 'Proveedor Test',
            'document' => 'NIT-T-001',
            'contact_type' => Customer::TYPE_SUPPLIER,
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->post(route('purchases.store'), [
            'branch_id' => $user->branch_id,
            'contact_id' => $contact->id,
            'supplier_name' => 'Temporal',
            'supplier_document' => 'TMP-1',
            'payment_method' => 'cash',
            'paid_total' => 999,
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 1,
                    'unit_cost' => 10,
                ],
            ],
        ]);

        $response->assertRedirect();
        $purchase = Purchase::query()->firstOrFail();

        $this->assertEquals($contact->name, $purchase->supplier_name);
        $this->assertEquals($contact->document, $purchase->supplier_document);
    }
}
