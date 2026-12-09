<?php

namespace Tests\Feature;

use App\Models\AdministrativeTenant;
use App\Models\Storefront;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class StorefrontCustomerAuthTest extends TestCase
{
    use RefreshDatabase;

    private AdministrativeTenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createAdministrativeSchema();
        $this->tenant = AdministrativeTenant::create([
            'tenant_uuid' => '018f0a50-7ec4-7e72-b7d1-0c4f2a8f4f1d',
            'name' => 'Tienda de prueba',
            'status' => 'active',
        ]);
        $this->grantStorefrontAccess($this->tenant);
        $this->tenant->update(['domain' => 'localhost']);
        Storefront::create(['company_id' => $this->tenant->id, 'domain' => 'localhost']);
    }

    public function test_a_new_contact_is_created_only_in_the_pos_and_its_identity_is_kept_in_session(): void
    {
        Http::fake(function (Request $request) {
            $this->assertStringEndsWith('/contacts', $request->url());
            $this->assertSame('ana@example.test', $request['email']);

            return Http::response(['customer' => [
                'external_customer_uuid' => '018f0a50-7ec4-7e72-b7d1-0c4f2a8f4f1e',
                'name' => 'Ana Compradora',
                'email' => 'ana@example.test',
                'phone' => '3001234567',
                'address' => null,
            ]], 201);
        });

        $response = $this->post('/registrate', [
            'name' => 'Ana Compradora',
            'email' => 'ana@example.test',
            'phone' => '3001234567',
            'password' => 'compras-seguras',
            'password_confirmation' => 'compras-seguras',
        ]);

        $response->assertRedirect('/');
        $response->assertSessionHas('ecommerce.contact.'.$this->tenant->id.'.email', 'ana@example.test');
    }

    public function test_an_existing_pos_contact_is_sent_to_password_recovery_without_creating_a_duplicate(): void
    {
        Http::fake(['*' => Http::response(['message' => 'Contacto existente'], 409)]);

        $this->post('/registrate', [
            'name' => 'Ana Compradora',
            'email' => 'ana@example.test',
            'password' => 'compras-seguras',
            'password_confirmation' => 'compras-seguras',
        ])->assertRedirect('/recuperar-contrasena?email=ana%40example.test');
    }

    public function test_invalid_registration_shows_spanish_errors_under_each_field_without_calling_the_pos(): void
    {
        app()->setLocale('es');
        Http::fake();

        $this->from('/registrate')->post('/registrate', [
            'name' => '',
            'email' => 'correo-malo',
            'password' => 'corta',
            'password_confirmation' => 'otra',
        ])->assertRedirect('/registrate')->assertSessionHasErrors([
            'name' => 'El campo nombre es obligatorio.',
            'email' => 'El campo correo electrónico debe ser un correo electrónico válido.',
            'password' => 'El campo contraseña debe tener al menos 8 caracteres.',
        ]);

        $this->post('/registrate', [
            'name' => 'Ana Compradora',
            'email' => 'ana@example.test',
            'password' => 'compras-seguras',
            'password_confirmation' => 'compras-distintas',
        ])->assertSessionHasErrors(['password' => 'La confirmación de contraseña no coincide.']);

        Http::assertNothingSent();

        $this->withSession(['errors' => (new \Illuminate\Support\ViewErrorBag)->put('default', new \Illuminate\Support\MessageBag([
            'email' => ['El campo correo electrónico debe ser un correo electrónico válido.'],
        ]))])->get('/registrate')->assertOk()
            ->assertSee('id="email-error" class="field-error"', false)
            ->assertSee('aria-invalid="true"', false)
            ->assertDontSee('id="name-error"', false);
    }

    public function test_registration_keeps_the_input_but_not_the_password_when_the_pos_fails(): void
    {
        Http::fake(['*' => Http::response(['message' => 'Error'], 500)]);

        $this->from('/registrate')->post('/registrate', [
            'name' => 'Ana Compradora',
            'email' => 'ana@example.test',
            'phone' => '3001234567',
            'password' => 'compras-seguras',
            'password_confirmation' => 'compras-seguras',
        ])->assertRedirect('/registrate')
            ->assertSessionHasErrors(['email' => 'No fue posible validar el contacto con el POS. Inténtalo nuevamente.'])
            ->assertSessionHasInput('name', 'Ana Compradora')
            ->assertSessionHasInput('phone', '3001234567')
            ->assertSessionMissing('_old_input.password')
            ->assertSessionMissing('ecommerce.contact.'.$this->tenant->id);
    }

    public function test_a_registered_contact_can_log_in_and_log_out(): void
    {
        Http::fake(function (Request $request) {
            $this->assertStringEndsWith('/contacts/login', $request->url());

            return $request['password'] === 'compras-seguras'
                ? Http::response(['customer' => [
                    'external_customer_uuid' => '018f0a50-7ec4-7e72-b7d1-0c4f2a8f4f1e',
                    'name' => 'Ana Compradora',
                    'email' => 'ana@example.test',
                ]], 200)
                : Http::response(['message' => 'Credenciales inválidas'], 422);
        });

        $this->from('/ingresar')->post('/ingresar', ['email' => 'ana@example.test', 'password' => 'incorrecta'])
            ->assertRedirect('/ingresar')
            ->assertSessionHasErrors(['email' => 'Las credenciales no son válidas para esta tienda.'])
            ->assertSessionMissing('ecommerce.contact.'.$this->tenant->id);

        $this->post('/ingresar', ['email' => 'ana@example.test', 'password' => 'compras-seguras'])
            ->assertRedirect('/')
            ->assertSessionHas('ecommerce.contact.'.$this->tenant->id.'.name', 'Ana Compradora');

        $this->post('/salir')->assertRedirect('/')
            ->assertSessionMissing('ecommerce.contact.'.$this->tenant->id);
    }
}
