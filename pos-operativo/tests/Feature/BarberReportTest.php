<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Customer;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class BarberReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_counts_completed_appointments_by_the_assigned_barber(): void
    {
        $this->seed();
        $admin = User::query()->where('email', 'admin@pos.test')->firstOrFail();
        $barber = User::factory()->create([
            'company_id' => $admin->company_id,
            'branch_id' => $admin->branch_id,
            'name' => 'Carlos Barbero',
        ]);
        $barber->assignRole('barbero');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->assertTrue($barber->fresh()->can('view_barber_reports'));
        $service = Product::query()->firstOrFail();
        $service->update(['product_type' => Product::TYPE_SERVICE]);
        $customer = Customer::query()->firstOrFail();
        Appointment::create([
            'company_id' => $admin->company_id,
            'branch_id' => $admin->branch_id,
            'customer_id' => $customer->id,
            'product_id' => $service->id,
            'barber_user_id' => $barber->id,
            'scheduled_at' => now()->subHour(),
            'duration_minutes' => 30,
            'status' => Appointment::STATUS_COMPLETED,
            'source' => 'pos',
        ]);

        $this->actingAs($admin)->get(route('reports.barbers'))
            ->assertOk()
            ->assertSee('Carlos Barbero')
            ->assertSee('Cortes atendidos')
            ->assertSee('1');

        $this->actingAs($barber)->get(route('reports.barbers'))
            ->assertOk()
            ->assertSee('Carlos Barbero');
    }
}
