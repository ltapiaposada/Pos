<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Company;
use App\Models\CompanyAsset;
use App\Models\CompanySubscription;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Services\AppointmentAvailabilityService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class InternalTenantApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_internal_password_update_is_scoped_to_the_users_company(): void
    {
        config(['integration.internal_token' => 'password-test-token']);
        $owner = Company::create(['tenant_uuid' => (string) \Illuminate\Support\Str::uuid(), 'name' => 'Titular', 'status' => Company::STATUS_ACTIVE]);
        $other = Company::create(['tenant_uuid' => (string) \Illuminate\Support\Str::uuid(), 'name' => 'Otra empresa', 'status' => Company::STATUS_ACTIVE]);
        $user = User::factory()->create(['company_id' => $owner->id]);
        $oldHash = $user->password;
        $oldRememberToken = $user->getRememberToken();
        $oldResetToken = Password::broker()->createToken($user);
        $passwordData = ['password' => 'PruebaSegura-01'];
        $path = "/api/v1/tenants/{$owner->tenant_uuid}/users/{$user->id}/password";

        $this->putJson($path, $passwordData)->assertUnauthorized();
        $this->withHeader('X-Internal-Token', 'password-test-token');
        $this->putJson("/api/v1/tenants/{$other->tenant_uuid}/users/{$user->id}/password", $passwordData)->assertNotFound();
        $this->assertSame($oldHash, $user->fresh()->password);
        $this->putJson($path, ['password' => str_repeat('á', 37)])->assertUnprocessable();
        $this->putJson($path, $passwordData)->assertOk()->assertExactJson(['updated' => true]);

        $updated = $user->fresh();
        $this->assertTrue(Hash::check($passwordData['password'], $updated->password));
        $this->assertNotSame($oldRememberToken, $updated->getRememberToken());
        $this->assertFalse(Password::broker()->tokenExists($updated, $oldResetToken));
    }

    public function test_it_requires_an_internal_token_to_provision_a_tenant(): void
    {
        config()->set('integration.internal_token', 'test-token');

        $this->postJson('/api/v1/tenants/provision', [
            'tenant_uuid' => '018f0a50-7ec4-7e72-b7d1-0c4f2a8f4f1c',
            'name' => 'Empresa API',
        ])->assertUnauthorized();
    }

    public function test_it_provisions_an_isolated_pos_company_for_a_platform_tenant(): void
    {
        config()->set('integration.internal_token', 'test-token');
        $company = Company::create([
            'tenant_uuid' => '018f0a50-7ec4-7e72-b7d1-0c4f2a8f4f1c',
            'name' => 'Empresa API',
            'identification' => '901234567',
            'email' => 'empresa@example.test',
            'phone' => '3001234567',
            'address' => 'Calle 10 # 20-30',
            'status' => Company::STATUS_ACTIVE,
        ]);
        CompanySubscription::create([
            'company_id' => $company->id,
            'plan_type' => 'pos',
            'billing_period' => CompanySubscription::PERIOD_MONTHLY,
            'start_date' => now()->subDay()->toDateString(),
            'end_date' => now()->addMonth()->toDateString(),
            'status' => CompanySubscription::STATUS_ACTIVE,
            'payment_status' => CompanySubscription::PAYMENT_STATUS_PAID,
        ]);
        Setting::create([
            'company_id' => $company->id,
            'key' => 'business',
            'value' => [
                'name' => 'Dato local antiguo',
                'logo_url' => 'https://legacy.example.test/logo.png',
                'payment_qr_url' => 'https://legacy.example.test/qr.png',
                'currency' => 'COP',
            ],
        ]);
        CompanyAsset::create([
            'company_id' => $company->id,
            'type' => CompanyAsset::TYPE_LOGO,
            'disk' => 'public',
            'path' => 'companies/1/logo.png',
            'url' => 'https://files.example.test/companies/1/logo.png',
        ]);

        $response = $this->withHeader('X-Internal-Token', 'test-token')->postJson('/api/v1/tenants/provision', [
            'tenant_uuid' => '018f0a50-7ec4-7e72-b7d1-0c4f2a8f4f1c',
            'name' => 'Empresa API',
            'email' => 'empresa@example.test',
        ]);

        $response->assertCreated()->assertJsonPath('tenant_uuid', '018f0a50-7ec4-7e72-b7d1-0c4f2a8f4f1c');
        $this->assertDatabaseHas('companies', ['tenant_uuid' => '018f0a50-7ec4-7e72-b7d1-0c4f2a8f4f1c']);
        $this->assertDatabaseCount('branches', 1);
        $this->assertDatabaseHas('taxes', ['company_id' => $company->id, 'name' => 'IVA 19%', 'rate' => 19]);
        $this->assertDatabaseHas('taxes', ['company_id' => $company->id, 'name' => 'Exento 0%', 'rate' => 0]);
        $this->assertSame('Dato local antiguo', Setting::where('company_id', $company->id)->where('key', 'business')->firstOrFail()->value['name']);
        $this->assertSame([
            'name' => 'Empresa API',
            'nit' => '901234567',
            'email' => 'empresa@example.test',
            'phone' => '3001234567',
            'address' => 'Calle 10 # 20-30',
        ], collect(Setting::businessProfile($company->id))->only(['name', 'nit', 'email', 'phone', 'address'])->all());
        $this->assertSame('https://files.example.test/companies/1/logo.png', Setting::businessProfile($company->id)['logo_url']);
        $this->assertNull(Setting::businessProfile($company->id)['payment_qr_url']);

        $company->update(['name' => 'Empresa maestra actualizada', 'phone' => '3007654321']);
        $this->assertSame('Empresa maestra actualizada', Setting::businessProfile($company->id)['name']);
        $this->assertSame('3007654321', Setting::businessProfile($company->id)['phone']);
    }

    public function test_it_does_not_provision_a_tenant_without_a_paid_subscription(): void
    {
        config()->set('integration.internal_token', 'test-token');

        $this->withHeader('X-Internal-Token', 'test-token')->postJson('/api/v1/tenants/provision', [
            'tenant_uuid' => '018f0a50-7ec4-7e72-b7d1-0c4f2a8f4f1e',
            'name' => 'Empresa impaga',
        ])->assertUnprocessable();

        $this->assertDatabaseCount('branches', 0);
    }

    public function test_it_registers_an_ecommerce_booking_as_an_unbilled_appointment(): void
    {
        $this->seed();
        config()->set('integration.internal_token', 'test-token');
        $user = User::withoutGlobalScopes()->where('email', 'admin@pos.test')->firstOrFail();
        $company = Company::withoutGlobalScopes()->findOrFail($user->company_id);
        $service = Product::withoutGlobalScopes()->where('company_id', $company->id)->firstOrFail();
        $service->update(['product_type' => Product::TYPE_SERVICE]);
        $customer = Customer::withoutGlobalScopes()->create([
            'company_id' => $company->id,
            'external_customer_uuid' => '018f0a50-7ec4-7e72-b7d1-0c4f2a8f4f1e',
            'name' => 'Cliente web',
            'email' => 'cliente@example.test',
            'contact_type' => Customer::TYPE_PERSON,
            'is_active' => true,
        ]);
        $scheduledAt = collect(range(1, 14))
            ->map(fn (int $days) => app(AppointmentAvailabilityService::class)->slots($company->id, now()->addDays($days))->first())
            ->filter()
            ->first();
        $this->assertNotNull($scheduledAt);

        $this->withHeader('X-Internal-Token', 'test-token')
            ->postJson("/api/v1/tenants/{$company->tenant_uuid}/appointments", [
                'customer_external_uuid' => $customer->external_customer_uuid,
                'product_id' => $service->id,
                'scheduled_at' => $scheduledAt->format('Y-m-d H:i:s'),
            ])
            ->assertCreated()
            ->assertJsonPath('appointment.status', 'pending');

        $this->assertDatabaseHas('appointments', [
            'company_id' => $company->id,
            'customer_id' => $customer->id,
            'product_id' => $service->id,
            'source' => 'ecommerce',
            'status' => 'pending',
            'sale_id' => null,
        ]);

        $secondSlot = app(AppointmentAvailabilityService::class)
            ->slots($company->id, $scheduledAt->toDateString())
            ->first();
        $this->assertNotNull($secondSlot);
        $this->withHeader('X-Internal-Token', 'test-token')
            ->postJson("/api/v1/tenants/{$company->tenant_uuid}/appointments", [
                'customer_external_uuid' => $customer->external_customer_uuid,
                'product_id' => $service->id,
                'scheduled_at' => $secondSlot->format('Y-m-d H:i:s'),
            ])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Este cliente ya tiene una cita asignada para ese día.');

        $appointment = Appointment::withoutGlobalScopes()->where('customer_id', $customer->id)->firstOrFail();
        $appointment->update(['status' => Appointment::STATUS_COMPLETED]);

        $this->withHeader('X-Internal-Token', 'test-token')
            ->postJson("/api/v1/tenants/{$company->tenant_uuid}/appointments", [
                'customer_external_uuid' => $customer->external_customer_uuid,
                'product_id' => $service->id,
                'scheduled_at' => $secondSlot->format('Y-m-d H:i:s'),
            ])
            ->assertCreated();

        $appointment = Appointment::withoutGlobalScopes()
            ->where('customer_id', $customer->id)
            ->where('status', Appointment::STATUS_PENDING)
            ->firstOrFail();
        $this->withHeader('X-Internal-Token', 'test-token')
            ->postJson("/api/v1/tenants/{$company->tenant_uuid}/customers/{$customer->external_customer_uuid}/appointments/{$appointment->id}/cancel")
            ->assertOk()
            ->assertJsonPath('appointment.status', 'cancelled');
        $this->assertSame('cancelled', $appointment->fresh()->status);
    }

    public function test_it_exposes_the_company_color_palette_to_ecommerce(): void
    {
        $this->seed();
        config()->set('integration.internal_token', 'test-token');
        $user = User::withoutGlobalScopes()->where('email', 'admin@pos.test')->firstOrFail();
        $company = Company::withoutGlobalScopes()->findOrFail($user->company_id);
        Setting::withoutGlobalScopes()->updateOrCreate(
            ['company_id' => $company->id, 'key' => 'business'],
            ['value' => ['currency' => 'COP', 'color_palette' => 'barberia']]
        );
        Setting::forgetValue('business', $company->id);

        $this->withHeader('X-Internal-Token', 'test-token')
            ->getJson("/api/v1/tenants/{$company->tenant_uuid}/storefront-theme")
            ->assertOk()
            ->assertJsonPath('palette.key', 'barberia')
            ->assertJsonPath('palette.primary', '#2563EB');
    }
}
