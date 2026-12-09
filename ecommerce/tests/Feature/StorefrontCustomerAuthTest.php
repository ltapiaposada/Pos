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

    public function test_a_guest_must_log_in_before_booking_an_appointment(): void
    {
        $this->get('/agendar')
            ->assertRedirect('/ingresar')
            ->assertSessionHas('url.intended', url('/agendar'))
            ->assertSessionHas('status', 'Inicia sesión o regístrate para agendar tu cita.');
    }

    public function test_booking_qr_offers_account_and_guest_flows_and_sends_the_selected_barber(): void
    {
        $token = '018f0a50-7ec4-7e72-b7d1-0c4f2a8f4f20';
        $memberUuid = '018f0a50-7ec4-7e72-b7d1-0c4f2a8f4f1e';
        $bookingPath = '/agendar?qr='.$token;
        $scheduledAt = now()->addDay()->setTime(10, 30)->toDateTimeString();
        Http::fake([
            '*/appointment-booking-codes/'.$token => Http::response(['enabled' => true]),
            '*/appointment-booking-codes/*' => Http::response([], 404),
            '*/catalog' => Http::response(['products' => [['id' => 87, 'name' => 'Corte', 'product_type' => 'service', 'price' => 12000]]]),
            '*/appointment-candidates' => Http::response(['slots' => [
                ['barber_id' => 12, 'barber_name' => 'Ana', 'scheduled_at' => $scheduledAt, 'label' => '10:30 a. m.'],
            ]]),
            '*/contacts' => Http::response(['customer' => ['external_customer_uuid' => $memberUuid, 'name' => 'Cliente', 'email' => 'cliente@example.test']], 201),
            '*/appointments' => Http::response(['appointment' => ['id' => 42, 'status' => 'pending']], 201),
        ]);

        $this->get('/apartar-cupo/'.$token)->assertOk()
            ->assertSee('Registrarme o iniciar sesión')->assertSee('Continuar sin registrarme');
        $this->get('/apartar-cupo/018f0a50-7ec4-7e72-b7d1-0c4f2a8f4f21')->assertNotFound();
        $this->get($bookingPath.'&guest=1')->assertOk()->assertSee('Peluquero disponible')->assertSee('Corte')
            ->assertSee('name="product_ids[]"', false)->assertSee('Revisar cupo')->assertDontSee('Calendario de reservas');

        $this->get($bookingPath.'&guest=1')->assertSee('name="guest_name"', false)->assertSee('Tu nombre');
        $booking = ['product_id' => 87, 'appointment_at' => $scheduledAt,
            'booking_code' => $token, 'barber_user_id' => 12];
        $this->post('/agendar', $booking + ['guest' => 1])->assertSessionHasErrors(['guest_name' => 'Escribe tu nombre para apartar el cupo.']);
        Http::assertNotSent(fn (Request $request) => str_ends_with($request->url(), '/appointments'));
        $this->post('/agendar', $booking + ['guest' => 1, 'guest_name' => '  Pedro Invitado  '])->assertRedirect($bookingPath.'&guest=1');
        Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/appointments')
            && strlen($request['guest_key'] ?? '') === 64 && $request['barber_user_id'] === 12 && $request['next_available'] === true
            && ($request['guest_name'] ?? null) === 'Pedro Invitado' && ! isset($request['customer_external_uuid']));

        $this->get($bookingPath)->assertRedirect('/ingresar')->assertSessionHas('url.intended', url($bookingPath));
        $this->post('/registrate', [
            'name' => 'Cliente', 'email' => 'cliente@example.test', 'password' => 'test-seguro',
            'password_confirmation' => 'test-seguro',
        ])->assertRedirect($bookingPath);
        $this->get('/apartar-cupo/'.$token)->assertRedirect($bookingPath)->assertDontSee('Continuar sin registrarme');
        $this->get($bookingPath.'&guest=1')->assertOk()->assertSee('Confirmar reserva')->assertDontSee('name="guest"', false);
        $this->post('/agendar', $booking + ['guest' => 1])->assertRedirect($bookingPath);
        Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/appointments')
            && ($request['customer_external_uuid'] ?? null) === $memberUuid && $request['barber_user_id'] === 12
            && $request['booking_code'] === $token && $request['next_available'] === true
            && ! isset($request['guest_key']) && ! isset($request['guest_name']));
        $this->postJson('/agendar/cupo-disponible', [
            'booking_code' => $token, 'barber_user_id' => 12, 'product_ids' => [87, 88], 'guest' => true,
        ])->assertOk()->assertJsonPath('slot.scheduled_at', $scheduledAt);
        Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/appointment-candidates')
            && ($request['customer_external_uuid'] ?? null) === $memberUuid && ($request['product_ids'] ?? []) === [87, 88]
            && ! isset($request['guest_key']));
        unset($booking['product_id']);
        $this->post('/agendar', $booking + ['product_ids' => [87, 88]])->assertRedirect($bookingPath);
        Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/appointments')
            && ($request['product_ids'] ?? []) === [87, 88] && ! isset($request['product_id']));
    }

    public function test_a_booking_is_created_directly_in_the_pos_without_adding_a_cart_item(): void
    {
        $scheduledAt = now()->addDay()->setTime(15, 0);

        Http::fake(function (Request $request) use ($scheduledAt) {
            $this->assertSame('POST', $request->method());
            $this->assertStringEndsWith('/tenants/'.$this->tenant->tenant_uuid.'/appointments', $request->url());
            $this->assertSame(87, $request['product_id']);
            $this->assertSame($scheduledAt->format('Y-m-d H:i:s'), $request['scheduled_at']);

            return Http::response(['appointment' => ['id' => 42, 'status' => 'pending']], 201);
        });

        $this->withSession([
            'ecommerce.contact.'.$this->tenant->id => [
                'external_customer_uuid' => '018f0a50-7ec4-7e72-b7d1-0c4f2a8f4f1e',
                'name' => 'Ana Compradora',
                'email' => 'ana@example.test',
            ],
        ])->post('/agendar', [
            'product_id' => 87,
            'appointment_at' => $scheduledAt->format('Y-m-d H:i:s'),
        ])->assertRedirect('/agendar')
            ->assertSessionHas('status', 'Tu cita quedó apartada. La empresa la verá en su agenda para confirmarla y facturarla.');

        $this->assertNull(session('ecommerce.cart.'.$this->tenant->id));
    }

    public function test_regular_booking_allows_several_services_and_choosing_the_barber(): void
    {
        $scheduledAt = now()->addDay()->setTime(15, 0)->format('Y-m-d H:i:s');
        Http::fake([
            '*/catalog' => Http::response(['products' => [
                ['id' => 87, 'name' => 'Corte', 'product_type' => 'service', 'price' => 20000],
                ['id' => 88, 'name' => 'Barba', 'product_type' => 'service', 'price' => 10000],
            ]]),
            '*/appointment-barbers' => Http::response(['barbers' => [['id' => 12, 'name' => 'Ana Barbera']]]),
            '*/appointment-dates*' => Http::response(['dates' => [now()->addDay()->toDateString()]]),
            '*/appointment-slots*' => Http::response(['slots' => [['value' => $scheduledAt, 'label' => '3:00 PM']]]),
            '*/appointments' => Http::response(['appointment' => ['id' => 43, 'status' => 'pending']], 201),
        ]);
        $this->withSession(['ecommerce.contact.'.$this->tenant->id => [
            'external_customer_uuid' => '018f0a50-7ec4-7e72-b7d1-0c4f2a8f4f1e', 'name' => 'Ana Compradora', 'email' => 'ana@example.test',
        ]]);

        $this->get('/agendar')->assertOk()->assertSee('Elige tus servicios')->assertSee('id="booking-barber"', false)
            ->assertSee('Ana Barbera')->assertSee('value="88"', false)->assertSee('type="checkbox"', false);
        $this->getJson('/fechas-disponibles?product_ids[]=87&product_ids[]=88&barber_user_id=12')->assertOk();
        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/appointment-dates')
            && ($request['product_ids'] ?? null) == [87, 88] && (int) ($request['barber_user_id'] ?? 0) === 12
            && ! isset($request['product_id']));
        $this->getJson('/horarios-disponibles?product_ids[]=87&product_ids[]=88&barber_user_id=12&date='.now()->addDay()->toDateString())
            ->assertOk()->assertJsonPath('slots.0.value', $scheduledAt);
        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/appointment-slots')
            && ($request['product_ids'] ?? null) == [87, 88] && (int) ($request['barber_user_id'] ?? 0) === 12);

        $this->post('/agendar', ['product_ids' => [87, 88], 'barber_user_id' => 12, 'appointment_at' => $scheduledAt])
            ->assertRedirect('/agendar')->assertSessionHasNoErrors();
        Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/appointments')
            && ($request['product_ids'] ?? null) === [87, 88] && $request['barber_user_id'] === 12
            && ($request['booking_code'] ?? null) === null && ! isset($request['next_available']));
    }

    public function test_a_customer_can_view_and_cancel_own_appointment(): void
    {
        $session = [
            'ecommerce.contact.'.$this->tenant->id => [
                'external_customer_uuid' => '018f0a50-7ec4-7e72-b7d1-0c4f2a8f4f1e',
                'name' => 'Ana Compradora',
                'email' => 'ana@example.test',
            ],
        ];
        Http::fake(function (Request $request) {
            if ($request->method() === 'POST') {
                $this->assertStringEndsWith('/appointments/42/cancel', $request->url());

                return Http::response(['appointment' => ['id' => 42, 'status' => 'cancelled']], 200);
            }

            $this->assertSame('GET', $request->method());
            $this->assertStringEndsWith('/customers/018f0a50-7ec4-7e72-b7d1-0c4f2a8f4f1e/appointments', $request->url());

            return Http::response(['appointments' => [[
                'id' => 42,
                'service' => 'Consulta visual',
                'scheduled_at' => now()->addDay()->toAtomString(),
                'status' => 'pending',
                'can_cancel' => true,
            ]]], 200);
        });
        $this->withSession($session)->get('/mis-citas')
            ->assertOk()
            ->assertSee('Consulta visual')
            ->assertSee('Cancelar cita');

        $this->withSession($session)->post('/mis-citas/42/cancelar')
            ->assertRedirect('/mis-citas')
            ->assertSessionHas('status', 'Tu cita fue cancelada.');
    }
}
