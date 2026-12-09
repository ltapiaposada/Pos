<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Setting;
use App\Models\Tax;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaxManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrator_can_create_and_manage_company_taxes(): void
    {
        $this->seed();
        $admin = User::query()->where('email', 'admin@pos.test')->firstOrFail();

        $this->actingAs($admin)->post(route('taxes.store'), [
            'name' => 'Impuesto saludable',
            'rate' => 8.5,
            'is_active' => true,
        ])->assertRedirect(route('taxes.index'));

        $tax = Tax::query()->where('name', 'Impuesto saludable')->firstOrFail();
        $this->assertSame($admin->company_id, $tax->company_id);
        $this->assertSame(8.5, (float) $tax->rate);

        Setting::query()->updateOrCreate(
            ['company_id' => $admin->company_id, 'key' => 'business'],
            ['value' => ['currency' => 'COP', 'default_tax_id' => $tax->id]],
        );

        $this->actingAs($admin)->put(route('taxes.update', $tax), [
            'name' => 'Impuesto saludable',
            'rate' => 8.5,
            'is_active' => false,
        ])->assertRedirect(route('taxes.index'));

        $this->assertFalse($tax->fresh()->is_active);
        $this->assertArrayNotHasKey('default_tax_id', Setting::query()->where('key', 'business')->firstOrFail()->value);
    }

    public function test_tax_assigned_to_products_cannot_be_deleted(): void
    {
        $this->seed();
        $admin = User::query()->where('email', 'admin@pos.test')->firstOrFail();
        $tax = Tax::query()->firstOrFail();
        Product::query()->firstOrFail()->update(['tax_id' => $tax->id]);

        $this->actingAs($admin)->delete(route('taxes.destroy', $tax))
            ->assertSessionHasErrors('tax');

        $this->assertDatabaseHas('taxes', ['id' => $tax->id]);
    }
}
