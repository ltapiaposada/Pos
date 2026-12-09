<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Customer;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class EcommerceCheckoutPriceTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_stale_checkout_total_cannot_create_a_sale_or_decrease_stock(): void
    {
        $this->seed();
        config(['integration.internal_token' => 'qa-checkout-token']);
        $admin = User::query()->where('email', 'admin@pos.test')->firstOrFail();
        $tenantUuid = (string) Str::uuid();
        Company::query()->whereKey($admin->company_id)->update(['tenant_uuid' => $tenantUuid]);
        $customer = Customer::withoutGlobalScopes()->where('company_id', $admin->company_id)->firstOrFail();
        $customerUuid = (string) Str::uuid();
        $customer->update(['external_customer_uuid' => $customerUuid]);
        $product = Product::withoutGlobalScopes()->where('company_id', $admin->company_id)->firstOrFail();
        $product->update(['sale_price' => 54000, 'tax_id' => null, 'is_visible_ecommerce' => true]);
        Setting::withoutGlobalScopes()->updateOrCreate(['key' => 'business', 'company_id' => $admin->company_id], [
            'value' => ['currency' => 'COP', 'ecommerce_flat_shipping' => 2000],
        ]);
        Setting::forgetValue('business', $admin->company_id);
        $inventory = Inventory::withoutGlobalScopes()->where('branch_id', $admin->branch_id)
            ->where('product_id', $product->id)->firstOrFail();
        $quantity = (float) $inventory->stock;
        $payload = [
            'tenant_uuid' => $tenantUuid,
            'external_order_uuid' => (string) Str::uuid(),
            'customer' => ['name' => $customer->name, 'external_customer_uuid' => $customerUuid],
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
            'payment_method' => 'contraentrega',
            'expected_total_before_coupon' => 52000,
            'expected_currency' => 'COP',
        ];
        $this->withHeader('X-Internal-Token', 'qa-checkout-token')
            ->postJson('/api/v1/orders', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('cart');

        $this->assertDatabaseCount('sales', 0);
        $this->assertSame($quantity, (float) $inventory->fresh()->stock);

        $payload['expected_total_before_coupon'] = 56000;
        $product->update(['is_visible_ecommerce' => false]);
        $this->postJson('/api/v1/orders', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('cart');
        $this->assertDatabaseCount('sales', 0);
        $this->assertSame($quantity, (float) $inventory->fresh()->stock);

        $product->update(['is_visible_ecommerce' => true]);
        $this->postJson('/api/v1/orders', $payload)
            ->assertCreated()
            ->assertJsonPath('total', '56000.00')
            ->assertJsonPath('currency', 'COP');
        $this->assertSame($quantity - 1, (float) $inventory->fresh()->stock);
    }
}
