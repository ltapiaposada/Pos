<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Tax;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogDeletionTest extends TestCase
{
    use RefreshDatabase;

    public function test_unused_catalog_records_can_be_removed_from_the_pos(): void
    {
        $this->seed();
        $admin = User::query()->where('email', 'admin@pos.test')->firstOrFail();
        $this->actingAs($admin);

        $category = Category::query()->create(['name' => 'Categoría temporal']);
        $contact = Customer::query()->create(['name' => 'Contacto temporal', 'is_active' => true]);
        $tax = Tax::query()->create(['name' => 'Impuesto temporal', 'rate' => 5, 'is_active' => true]);

        $this->delete(route('categories.destroy', $category))->assertRedirect(route('categories.index'));
        $this->delete(route('customers.destroy', $contact))->assertRedirect(route('customers.index'));
        $this->delete(route('taxes.destroy', $tax))->assertRedirect(route('taxes.index'));
        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
        $this->assertSoftDeleted($contact);
        $this->assertDatabaseMissing('taxes', ['id' => $tax->id]);
    }
}
