<?php

namespace Tests\Feature;

use App\Models\Entitlement;
use App\Models\ClientPayment;
use App\Models\Plan;
use App\Models\PlatformService;
use App\Models\ProvisioningJob;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdministrationDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->signInPlatformAdministrator();
    }

    public function test_operational_user_password_can_be_updated_separately_from_email_recovery(): void
    {
        $company = Tenant::create([
            'tenant_uuid' => '018f0a50-7ec4-7e72-b7d1-0c4f2a8f4f1c',
            'name' => 'Barbería QA',
            'status' => 'active',
        ]);
        config(['integration.pos_url' => 'http://pos.test', 'integration.internal_token' => 'password-test-token']);
        $user = ['id' => 7, 'name' => 'Administrador QA', 'email' => 'administrador@example.test', 'is_active' => true];
        $posUrl = 'http://pos.test/api/v1/tenants/'.$company->tenant_uuid.'/users/7';
        Http::fake([
            $posUrl.'/password' => Http::response(['updated' => true]),
            $posUrl.'/password-reset' => Http::response(['sent' => true]),
            $posUrl => Http::response(['user' => $user]),
        ]);

        $editUrl = route('users.edit', [$company, 7]);
        $passwordUrl = route('users.password.update', [$company, 7]);
        $this->get($editUrl)->assertOk()->assertSee('Actualizar contraseña')->assertSee('Enviar cambio de contraseña');
        $this->from($editUrl)->put($passwordUrl, ['password' => 'PruebaSegura-01', 'password_confirmation' => 'OtraClave-01'])
            ->assertSessionHasErrors('password');
        $this->assertNull(session()->getOldInput('password'));
        Http::assertNotSent(fn (Request $request) => $request->method() === 'PUT');

        $this->put($passwordUrl, ['password' => 'PruebaSegura-01', 'password_confirmation' => 'PruebaSegura-01'])
            ->assertRedirect($editUrl)->assertSessionHas('success', 'Contraseña actualizada en el POS.');
        Http::assertSent(fn (Request $request) => $request->method() === 'PUT' && $request->url() === $posUrl.'/password'
            && $request->data() === ['password' => 'PruebaSegura-01']
            && $request->hasHeader('X-Internal-Token', 'password-test-token'));

        $this->from($editUrl)->post(route('users.password-reset', [$company, 7]))
            ->assertRedirect($editUrl)->assertSessionHas('success', 'Correo para cambio de contraseña enviado.');
        Http::assertSent(fn (Request $request) => $request->method() === 'POST' && $request->url() === $posUrl.'/password-reset');
    }

    public function test_it_displays_and_creates_companies_from_the_administration_panel(): void
    {
        $this->get('/')->assertOk()->assertSee('Administración');

        $response = $this->post('/companies', [
            'name' => 'Empresa Visual',
            'domain' => 'visual.test',
            'email' => 'admin@visual.test',
            'primary_admin_name' => 'Ana Principal',
            'primary_admin_email' => 'ana@visual.test',
            'primary_admin_password' => 'ClaveSegura123',
            'primary_admin_password_confirmation' => 'ClaveSegura123',
            'services' => ['pos', 'ecommerce'],
        ]);

        $company = Tenant::where('name', 'Empresa Visual')->firstOrFail();
        $response->assertRedirect(route('companies.activation', $company));
        $this->assertDatabaseHas('companies', ['id' => $company->id, 'domain' => 'visual.test']);
        $this->assertSame('Ana Principal', $company->primary_admin_name);
        $this->assertSame('ana@visual.test', $company->primary_admin_email);
        $this->assertSame('ClaveSegura123', $company->primary_admin_password);
        $this->assertDatabaseCount('entitlements', 3);
        $this->get(route('companies.edit', $company))->assertOk()->assertSee('Datos generales');
        $this->get(route('companies.activation', $company))->assertOk()->assertSee('Completa estos tres pasos en orden');
        $this->get(route('companies.applications', $company))->assertOk()->assertSee('Elige las aplicaciones');
        $this->get(route('companies.subscriptions', $company))->assertOk()->assertSee('Plan y pago');
        $this->get(route('companies.payments', $company))->assertOk()->assertSee('Registrar pago');
        $this->get(route('companies.provisioning', $company))->assertOk()->assertSee('Activar empresa');
        $this->assertTrue(Entitlement::where('company_id', $company->id)->where('service', 'pos')->where('status', 'enabled')->exists());
    }

    public function test_a_custom_service_with_a_pos_profile_can_continue_after_a_paid_subscription(): void
    {
        $this->post(route('services.store'), [
            'name' => 'POS autónomo',
            'slug' => 'pos-autonomo',
            'pos_profile' => 'pos',
        ])->assertSessionHasNoErrors();
        $service = PlatformService::where('slug', 'pos-autonomo')->firstOrFail();
        $plan = Plan::create([
            'platform_service_id' => $service->id,
            'name' => 'Plan autónomo mensual',
            'slug' => 'autonomo-mensual',
            'billing_period' => 'monthly',
            'price' => 0,
            'currency' => 'COP',
            'is_active' => true,
        ]);
        $company = Tenant::create([
            'tenant_uuid' => (string) \Illuminate\Support\Str::uuid(),
            'name' => 'Empresa autónoma',
            'status' => 'active',
        ]);
        Entitlement::create(['company_id' => $company->id, 'service' => 'pos', 'status' => 'enabled']);

        $this->get(route('companies.subscriptions', $company))->assertOk()->assertSee($plan->name);
        $this->post(route('companies.subscriptions.store', $company), [
            'plan_id' => $plan->id,
            'starts_at' => now()->toDateString(),
            'status' => 'active',
        ])->assertRedirect(route('companies.payments', $company));

        $subscription = $company->subscriptions()->sole();
        $this->post(route('companies.payments.store', $company), ['subscription_id' => $subscription->id, 'status' => 'paid'])
            ->assertSessionHasNoErrors();
        $this->get(route('companies.provisioning', $company))->assertOk()->assertSee('Activar empresa ahora');
    }

    public function test_it_edits_and_deletes_unused_catalog_items(): void
    {
        $service = PlatformService::create(['name' => 'Servicio temporal', 'slug' => 'temporal', 'is_active' => true]);
        $plan = Plan::create([
            'platform_service_id' => $service->id,
            'name' => 'Plan temporal',
            'slug' => 'temporal-mensual',
            'billing_period' => 'monthly',
            'price' => 25000,
            'currency' => 'COP',
            'is_active' => true,
        ]);

        $this->get(route('services.edit', $service))->assertOk()->assertSee('Editar servicio');
        $this->put(route('services.update', $service), ['name' => 'Servicio actualizado', 'slug' => 'temporal', 'is_active' => 1])->assertRedirect(route('catalog.index'));
        $this->get(route('plans.edit', $plan))->assertOk()->assertSee('Editar plan');
        $this->put(route('plans.update', $plan), ['platform_service_id' => $service->id, 'name' => 'Plan actualizado', 'slug' => 'temporal-mensual', 'billing_period' => 'annual', 'price' => 30000, 'currency' => 'cop', 'is_active' => 1])->assertRedirect(route('catalog.index'));
        $this->delete(route('plans.destroy', $plan))->assertSessionHas('success');
        $this->delete(route('services.destroy', $service))->assertSessionHas('success');

        $this->assertDatabaseMissing('plans', ['id' => $plan->id]);
        $this->assertDatabaseMissing('platform_services', ['id' => $service->id]);
    }

    public function test_completed_paid_company_shows_manage_instead_of_activate_in_the_company_list(): void
    {
        $this->get(route('companies.index'));
        $company = Tenant::create(['tenant_uuid' => (string) \Illuminate\Support\Str::uuid(), 'name' => 'Empresa lista', 'status' => 'active']);
        $pos = PlatformService::where('slug', 'pos')->firstOrFail();
        foreach (['pos', 'ecommerce'] as $service) {
            Entitlement::create(['company_id' => $company->id, 'service' => $service, 'status' => 'enabled']);
            ProvisioningJob::create(['company_id' => $company->id, 'target' => $service, 'action' => 'provision', 'status' => 'completed', 'payload' => []]);
        }
        Subscription::create([
            'company_id' => $company->id,
            'platform_service_id' => $pos->id,
            'status' => 'active',
            'payment_status' => 'paid',
            'starts_at' => now()->subDay(),
        ]);

        $this->get(route('companies.index'))
            ->assertOk()
            ->assertSee('Gestionar →')
            ->assertDontSee('Activar →');

        $this->get(route('companies.provisioning', $company))
            ->assertOk()
            ->assertSee('La empresa ya está activa')
            ->assertDontSee('Activar empresa ahora');
    }

    public function test_a_subscription_uses_its_plan_period_when_no_end_date_is_sent(): void
    {
        $this->get(route('companies.index'));
        $company = Tenant::create(['tenant_uuid' => (string) \Illuminate\Support\Str::uuid(), 'name' => 'Empresa con vigencia', 'status' => 'active']);
        $plan = Plan::where('slug', 'barberia-mensual')->firstOrFail();

        $this->post(route('companies.subscriptions.store', $company), [
            'plan_id' => $plan->id,
            'starts_at' => '2026-11-14',
            'status' => 'active',
        ])->assertRedirect(route('companies.payments', $company));

        $subscription = Subscription::query()
            ->where('company_id', $company->id)
            ->where('plan_id', $plan->id)
            ->firstOrFail();

        $this->assertSame('2026-12-14', $subscription->ends_at->toDateString());
    }

    public function test_step_two_can_remove_an_incorrect_plan_and_its_payments(): void
    {
        $this->get(route('companies.index'));
        $company = Tenant::create(['tenant_uuid' => (string) \Illuminate\Support\Str::uuid(), 'name' => 'Empresa corregible', 'status' => 'active']);
        $plan = Plan::where('slug', 'barberia-mensual')->firstOrFail();
        $subscription = Subscription::create([
            'company_id' => $company->id,
            'platform_service_id' => $plan->platform_service_id,
            'plan_id' => $plan->id,
            'status' => 'active',
            'payment_status' => 'paid',
            'starts_at' => now(),
        ]);
        $payment = ClientPayment::create([
            'company_id' => $company->id,
            'subscription_id' => $subscription->id,
            'amount' => 1,
            'currency' => 'COP',
            'status' => 'paid',
        ]);

        $this->delete(route('companies.subscriptions.destroy', [$company, $subscription]))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('subscriptions', ['id' => $subscription->id]);
        $this->assertDatabaseMissing('client_payments', ['id' => $payment->id]);
    }

    public function test_step_two_allows_continuing_without_adding_another_plan_when_one_is_paid(): void
    {
        $this->get(route('companies.index'));
        $company = Tenant::create(['tenant_uuid' => (string) \Illuminate\Support\Str::uuid(), 'name' => 'Empresa lista para continuar', 'status' => 'active']);
        $plan = Plan::where('slug', 'optica-mensual')->firstOrFail();
        Subscription::create([
            'company_id' => $company->id,
            'platform_service_id' => $plan->platform_service_id,
            'plan_id' => $plan->id,
            'status' => 'active',
            'payment_status' => 'paid',
            'starts_at' => now()->subDay(),
        ]);

        $this->get(route('companies.subscriptions', $company))
            ->assertOk()
            ->assertSee('Continuar al paso 3');
    }

    public function test_step_two_links_each_pending_plan_to_its_payment_form(): void
    {
        $this->get(route('companies.index'));
        $company = Tenant::create(['tenant_uuid' => (string) \Illuminate\Support\Str::uuid(), 'name' => 'Empresa pendiente', 'status' => 'active']);
        $plan = Plan::where('slug', 'barberia-mensual')->firstOrFail();
        $subscription = Subscription::create([
            'company_id' => $company->id,
            'platform_service_id' => $plan->platform_service_id,
            'plan_id' => $plan->id,
            'status' => 'active',
            'payment_status' => 'pending',
            'starts_at' => now(),
        ]);

        $this->get(route('companies.subscriptions', $company))
            ->assertOk()
            ->assertSee('Registrar pago')
            ->assertSee(route('companies.payments', ['company' => $company, 'subscription_id' => $subscription->id]), false);
        $this->get(route('companies.payments', ['company' => $company, 'subscription_id' => $subscription->id]))
            ->assertOk()
            ->assertSee('selected', false);
    }

    public function test_validation_messages_are_shown_in_spanish(): void
    {
        $this->from(route('companies.create'))
            ->post(route('companies.store'), [])
            ->assertRedirect(route('companies.create'))
            ->assertSessionHasErrors([
                'name' => 'El campo nombre es obligatorio.',
            ]);
    }

    public function test_platform_administrator_can_update_its_own_password(): void
    {
        /** @var User $user */
        $user = auth()->user();

        $this->get(route('account.password.edit'))
            ->assertOk()
            ->assertSee('Actualizar contraseña');

        $this->put(route('account.password.update'), [
            'current_password' => 'password',
            'password' => 'NuevaClaveSegura123',
            'password_confirmation' => 'NuevaClaveSegura123',
        ])->assertSessionHas('success');

        $this->assertTrue(Hash::check('NuevaClaveSegura123', $user->fresh()->password));
    }
}
