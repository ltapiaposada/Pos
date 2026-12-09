<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CompanyAsset;
use App\Models\CompanySubscription;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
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
        $this->assertDatabaseHas('customers', [
            'company_id' => $company->id,
            'document' => \App\Models\Customer::FINAL_CONSUMER_DOCUMENT,
            'name' => \App\Models\Customer::FINAL_CONSUMER_NAME,
            'is_active' => true,
        ]);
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

    public function test_it_exposes_the_company_color_palette_to_ecommerce(): void
    {
        $this->seed();
        config()->set('integration.internal_token', 'test-token');
        $user = User::withoutGlobalScopes()->where('email', 'admin@pos.test')->firstOrFail();
        $company = Company::withoutGlobalScopes()->findOrFail($user->company_id);
        Setting::withoutGlobalScopes()->updateOrCreate(
            ['company_id' => $company->id, 'key' => 'business'],
            ['value' => ['currency' => 'COP', 'color_palette' => 'azul']]
        );
        Setting::forgetValue('business', $company->id);

        $this->withHeader('X-Internal-Token', 'test-token')
            ->getJson("/api/v1/tenants/{$company->tenant_uuid}/storefront-theme")
            ->assertOk()
            ->assertJsonPath('palette.key', 'azul')
            ->assertJsonPath('palette.primary', '#2563EB');
    }
}
