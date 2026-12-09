<?php

namespace Tests\Feature;

use App\Models\AppointmentSchedule;
use App\Models\AppointmentUnavailableDate;
use App\Models\Appointment;
use App\Models\CashRegisterSession;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use App\Services\AppointmentAvailabilityService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppointmentScheduleTest extends TestCase
{
    use RefreshDatabase;

    public function test_barber_can_operate_a_cash_register_and_only_manage_personal_appointments(): void
    {
        $this->seed();
        $admin = User::query()->where('email', 'admin@pos.test')->firstOrFail();
        [$barber, $otherBarber] = User::factory()->count(2)->create([
            'company_id' => $admin->company_id,
            'branch_id' => $admin->branch_id,
        ])->all();
        $barber->assignRole('barbero');
        $otherBarber->assignRole('barbero');
        $service = Product::query()->firstOrFail();
        $service->update(['product_type' => Product::TYPE_SERVICE]);
        $customer = Customer::query()->firstOrFail();
        $appointmentData = [
            'branch_id' => $admin->branch_id,
            'customer_id' => $customer->id,
            'product_id' => $service->id,
            'scheduled_at' => now()->addDay()->setTime(10, 0)->toDateTimeString(),
            'duration_minutes' => 30,
            'status' => Appointment::STATUS_PENDING,
        ];
        $own = Appointment::query()->create($appointmentData + ['company_id' => $admin->company_id, 'barber_user_id' => $barber->id]);
        $other = Appointment::query()->create($appointmentData + ['company_id' => $admin->company_id, 'barber_user_id' => $otherBarber->id]);

        $this->actingAs($barber)->get(route('appointments.index'))
            ->assertOk()->assertSee(route('appointments.edit', $own))->assertDontSee(route('appointments.edit', $other));
        $this->get(route('appointments.edit', $other))->assertForbidden();
        $this->put(route('appointments.update', $other), $appointmentData)->assertForbidden();
        $this->put(route('appointments.update', $own), $appointmentData + ['barber_user_id' => $otherBarber->id])->assertForbidden();
        $this->post(route('appointments.cancel', $other))->assertForbidden();
        $this->postJson(route('appointments.invoice', $other), ['payment_method' => 'cash'])->assertForbidden();
        $this->get(route('pos.index', ['appointment_id' => $other->id]))->assertForbidden();
        $this->getJson(route('appointments.available-slots', [
            'date' => $other->scheduled_at->toDateString(), 'except_appointment_id' => $other->id,
        ]))->assertForbidden();

        $this->get(route('cash-register.index'))->assertOk();
        $this->post(route('cash-register.open'), ['branch_id' => $barber->branch_id, 'opening_amount' => 0])
            ->assertRedirect(route('cash-register.index'));
        $this->assertDatabaseHas('cash_register_sessions', ['user_id' => $barber->id, 'status' => 'open']);
        $this->postJson(route('pos.checkout'), [
            'appointment_id' => $other->id,
            'branch_id' => $barber->branch_id,
            'customer_id' => $customer->id,
            'items' => [['product_id' => $service->id, 'quantity' => 1, 'unit_price' => $service->sale_price]],
            'payments' => [['method' => 'cash', 'amount' => $service->sale_price]],
        ])->assertForbidden();
        $this->post(route('cash-register.close'), ['branch_id' => $barber->branch_id, 'closing_amount' => '0'])
            ->assertSessionHasNoErrors()->assertSessionHas('status', 'Caja cerrada.');
        $this->assertDatabaseHas('cash_register_sessions', ['user_id' => $barber->id, 'status' => 'closed']);
        $this->actingAs($admin)->get(route('appointments.edit', $other))->assertOk();
    }

    public function test_barber_booking_code_stores_guest_and_registered_reservations_and_keeps_staff_capacity_separate(): void
    {
        $this->seed();
        $admin = User::query()->where('email', 'admin@pos.test')->firstOrFail();
        $company = $admin->company;
        $company->update(['domain' => 'barberia.test', 'tenant_uuid' => (string) \Illuminate\Support\Str::uuid()]);
        $service = Product::query()->firstOrFail();
        $service->update(['product_type' => Product::TYPE_SERVICE, 'is_active' => true, 'is_visible_ecommerce' => true]);
        $guest = Customer::query()->firstOrCreate(
            ['company_id' => $company->id, 'document' => '222222222222'], ['name' => 'Consumidor Final', 'is_active' => true]
        );
        $member = Customer::query()->create([
            'company_id' => $company->id, 'name' => 'Cliente registrado', 'is_active' => true,
            'external_customer_uuid' => (string) \Illuminate\Support\Str::uuid(),
        ]);
        $barbers = User::factory()->count(3)->create(['company_id' => $company->id, 'branch_id' => $admin->branch_id]);
        $barbers->each(fn ($barber) => $barber->assignRole('barbero'));
        $this->actingAs($admin)
            ->post(route('appointments.booking-code.store'))->assertRedirect(route('appointments.booking-code.show'));
        $code = \App\Models\AppointmentBookingCode::where('company_id', $company->id)->sole();
        $this->assertStringContainsString('<svg', $code->svg);
        $this->get(route('appointments.booking-code.show'))->assertOk()->assertSee('Imprimir QR')->assertSee('Actualizar QR');
        $this->post(route('appointments.booking-code.store'))->assertRedirect()->assertSessionHas('booking_code_status', 'QR actualizado.');
        $this->assertDatabaseCount('appointment_booking_codes', 1);
        $updatedCode = $code->fresh();
        $this->assertSame($code->token, $updatedCode->token);
        $this->assertSame($code->url, $updatedCode->url);
        $this->assertNotSame($code->svg, $updatedCode->svg);
        $this->post(route('appointments.booking-code.store'))->assertRedirect();
        $this->assertNotSame($updatedCode->svg, $code->fresh()->svg);

        [$first, $second, $unscheduled] = $barbers->all();
        $date = now()->next(Carbon::MONDAY)->toDateString();
        $this->travelTo(Carbon::parse($date.' 09:50:00'));
        foreach ([$first, $second] as $barber) {
            $this->put(route('appointments.schedule.update'), [
                'barber_user_id' => $barber->id,
                'schedule' => [1 => [1 => ['is_open' => 1, 'starts_at' => '10:00', 'ends_at' => '11:00', 'slot_minutes' => 30]]],
            ])->assertRedirect(route('appointments.schedule.edit', ['barber_user_id' => $barber->id]));
        }
        config(['integration.internal_token' => 'booking-test-token']);
        $base = "/api/v1/tenants/{$company->tenant_uuid}";
        $this->withHeader('X-Internal-Token', 'booking-test-token')
            ->getJson($base.'/appointment-booking-codes/'.$code->token)->assertOk();
        $filters = http_build_query(['product_id' => $service->id, 'date' => $date, 'booking_code' => $code->token]);
        $this->getJson($base.'/appointment-slots?'.$filters)->assertOk()->assertJsonCount(4, 'slots')
            ->assertJsonMissing(['barber_id' => $unscheduled->id]);
        $booking = [
            'product_id' => $service->id, 'scheduled_at' => $date.' 10:00:00',
            'booking_code' => $code->token, 'barber_user_id' => $first->id, 'guest_key' => str_repeat('a', 64),
            'guest_name' => 'Pedro Invitado',
        ];
        $candidateRequest = ['booking_code' => $code->token, 'product_id' => $service->id, 'guest_key' => $booking['guest_key']];
        $this->postJson($base.'/appointment-candidates', $candidateRequest)->assertOk()->assertJsonCount(2, 'slots')
            ->assertJsonFragment(['barber_id' => $first->id, 'scheduled_at' => $date.' 10:00:00'])
            ->assertJsonMissing(['barber_id' => $unscheduled->id]);
        $this->postJson($base.'/appointments', array_replace($booking, [
            'scheduled_at' => $date.' 10:30:00', 'next_available' => true,
        ]))->assertUnprocessable();
        $this->postJson($base.'/appointments', array_replace($booking, ['guest_name' => null, 'next_available' => true]))
            ->assertUnprocessable()->assertJsonValidationErrors('guest_name');
        $this->postJson($base.'/appointments', $booking + ['next_available' => true])->assertCreated();
        $this->assertDatabaseHas('appointments', [
            'customer_id' => $guest->id, 'barber_user_id' => $first->id, 'source' => 'qr', 'status' => Appointment::STATUS_PENDING,
            'guest_name' => 'Pedro Invitado',
        ]);
        $this->get(route('appointments.index', ['date' => $date]))->assertOk()->assertSee('Pedro Invitado (sin registro)');
        $this->postJson($base.'/appointments', array_replace($booking, ['guest_key' => str_repeat('b', 64), 'next_available' => true]))->assertUnprocessable();
        $this->postJson($base.'/appointment-candidates', array_replace($candidateRequest, ['guest_key' => str_repeat('b', 64)]))
            ->assertOk()->assertJsonFragment(['barber_id' => $first->id, 'scheduled_at' => $date.' 10:30:00']);
        $this->postJson($base.'/appointment-candidates', $candidateRequest)->assertOk()
            ->assertJsonFragment(['barber_id' => $first->id, 'scheduled_at' => now()->addWeek()->toDateString().' 10:00:00']);
        $this->postJson($base.'/appointments', array_replace($booking, ['barber_user_id' => $second->id]))->assertUnprocessable();
        $this->postJson($base.'/appointments', array_replace($booking, ['barber_user_id' => $unscheduled->id]))->assertUnprocessable();
        $this->postJson($base.'/appointments', array_replace($booking, [
            'guest_key' => null, 'customer_external_uuid' => $member->external_customer_uuid, 'barber_user_id' => $second->id,
        ]))->assertCreated();
        $this->assertDatabaseHas('appointments', ['customer_id' => $member->id, 'barber_user_id' => $second->id]);
        $this->postJson($base.'/appointments', array_replace($booking, [
            'guest_key' => str_repeat('b', 64), 'scheduled_at' => $date.' 10:30:00',
        ]))->assertCreated();

        AppointmentUnavailableDate::create(['company_id' => $company->id, 'unavailable_on' => $date]);
        $this->getJson($base.'/appointment-slots?'.$filters)->assertOk()->assertJsonCount(0, 'slots');
    }

    public function test_qr_multiple_services_need_consecutive_capacity_and_share_a_single_invoice(): void
    {
        $this->seed();
        $admin = User::query()->where('email', 'admin@pos.test')->firstOrFail();
        $company = $admin->company;
        $company->update(['domain' => 'barberia.test', 'tenant_uuid' => (string) \Illuminate\Support\Str::uuid()]);
        $barber = User::factory()->create(['company_id' => $company->id, 'branch_id' => $admin->branch_id]);
        $barber->assignRole('barbero');
        $cut = Product::query()->firstOrFail();
        $cut->update(['name' => 'Corte', 'product_type' => Product::TYPE_SERVICE, 'sale_price' => 20000, 'tax_id' => null, 'is_visible_ecommerce' => true]);
        $beard = $cut->replicate(['barcode']);
        $beard->fill(['name' => 'Barba', 'sku' => 'QA-BARBA', 'sale_price' => 10000])->save();
        $this->actingAs($admin)->post(route('appointments.booking-code.store'))->assertRedirect();
        $token = \App\Models\AppointmentBookingCode::where('company_id', $company->id)->sole()->token;
        $date = now()->next(Carbon::MONDAY)->toDateString();
        $this->travelTo(Carbon::parse($date.' 09:50:00'));
        $this->put(route('appointments.schedule.update'), ['barber_user_id' => $barber->id,
            'schedule' => [1 => [1 => ['is_open' => 1, 'starts_at' => '10:00', 'ends_at' => '12:00', 'slot_minutes' => 30]]],
        ])->assertRedirect();
        $customer = Customer::query()->create([
            'company_id' => $company->id, 'name' => 'Cliente de varios servicios', 'is_active' => true,
            'external_customer_uuid' => (string) \Illuminate\Support\Str::uuid(),
        ]);
        Appointment::query()->create([
            'company_id' => $company->id, 'branch_id' => $barber->branch_id, 'barber_user_id' => $barber->id,
            'customer_id' => Customer::query()->firstOrFail()->id, 'product_id' => $cut->id,
            'scheduled_at' => $date.' 10:30:00', 'duration_minutes' => 30, 'status' => Appointment::STATUS_CONFIRMED,
        ]);

        config(['integration.internal_token' => 'booking-test-token']);
        $this->withHeader('X-Internal-Token', 'booking-test-token');
        $base = "/api/v1/tenants/{$company->tenant_uuid}";
        $selection = ['customer_external_uuid' => $customer->external_customer_uuid, 'booking_code' => $token,
            'product_ids' => [$cut->id, $beard->id], 'barber_user_id' => $barber->id];
        $this->postJson($base.'/appointment-candidates', $selection)->assertOk()
            ->assertJsonPath('slots.0.scheduled_at', $date.' 11:00:00')
            ->assertJsonPath('slots.0.duration_minutes', 60)
            ->assertJsonPath('slots.0.total', 30000);
        $this->postJson($base.'/appointments', $selection + ['scheduled_at' => $date.' 10:00:00'])->assertUnprocessable();
        $booking = $this->postJson($base.'/appointments', $selection + ['scheduled_at' => $date.' 11:00:00'])->assertCreated();
        $appointment = Appointment::query()->findOrFail($booking->json('appointment.id'));
        $this->assertSame(60, $appointment->duration_minutes);
        $this->assertEqualsCanonicalizing([$cut->id, $beard->id], $appointment->services->modelKeys());
        $this->getJson($base.'/customers/'.$customer->external_customer_uuid.'/appointments')
            ->assertOk()->assertJsonPath('appointments.0.service', 'Barba, Corte');
        $this->post(route('cash-register.open'), ['branch_id' => $admin->branch_id, 'opening_amount' => '0'])
            ->assertSessionHasNoErrors();
        $this->postJson(route('appointments.invoice', $appointment), ['payment_method' => 'cash'])->assertOk();
        $sale = $appointment->fresh()->sale;
        $this->assertEqualsCanonicalizing([$cut->id, $beard->id], $sale->items->pluck('product_id')->all());
        $this->assertSame(30000.0, (float) $sale->total);
    }

    public function test_regular_online_booking_chooses_barber_and_several_services_without_qr(): void
    {
        $this->seed();
        $admin = User::query()->where('email', 'admin@pos.test')->firstOrFail();
        $company = $admin->company;
        $company->update(['domain' => 'barberia.test', 'tenant_uuid' => (string) \Illuminate\Support\Str::uuid()]);
        [$barber, $other] = User::factory()->count(2)->create(['company_id' => $company->id, 'branch_id' => $admin->branch_id])->all();
        $barber->assignRole('barbero');
        $other->assignRole('barbero');
        $cut = Product::query()->firstOrFail();
        $cut->update(['name' => 'Corte', 'product_type' => Product::TYPE_SERVICE, 'sale_price' => 20000, 'tax_id' => null, 'is_visible_ecommerce' => true]);
        $beard = $cut->replicate(['barcode']);
        $beard->fill(['name' => 'Barba', 'sku' => 'QA-BARBA-REG', 'sale_price' => 10000])->save();
        $date = now()->next(Carbon::MONDAY)->toDateString();
        $this->travelTo(Carbon::parse($date.' 08:00:00'));
        $this->actingAs($admin)->put(route('appointments.schedule.update'), ['barber_user_id' => $barber->id,
            'schedule' => [1 => [1 => ['is_open' => 1, 'starts_at' => '10:00', 'ends_at' => '12:00', 'slot_minutes' => 30]]],
        ])->assertSessionHas('status', 'Horarios disponibles actualizados.');
        $this->get(route('appointments.schedule.edit'))->assertOk()
            ->assertDontSee('Para recibir reservas en la tienda necesitas un servicio facturable.');
        $customer = Customer::query()->create([
            'company_id' => $company->id, 'name' => 'Cliente web', 'is_active' => true,
            'external_customer_uuid' => (string) \Illuminate\Support\Str::uuid(),
        ]);
        Appointment::query()->create([
            'company_id' => $company->id, 'branch_id' => $barber->branch_id, 'barber_user_id' => $barber->id,
            'customer_id' => Customer::query()->firstOrFail()->id, 'product_id' => $cut->id,
            'scheduled_at' => $date.' 10:30:00', 'duration_minutes' => 30, 'status' => Appointment::STATUS_CONFIRMED,
        ]);

        config(['integration.internal_token' => 'booking-test-token']);
        $this->withHeader('X-Internal-Token', 'booking-test-token');
        $base = "/api/v1/tenants/{$company->tenant_uuid}";
        $this->getJson($base.'/appointment-barbers')->assertOk()
            ->assertExactJson(['barbers' => [['id' => $barber->id, 'name' => $barber->name]]]);
        $selection = ['product_ids' => [$cut->id, $beard->id], 'barber_user_id' => $barber->id];
        $this->getJson($base.'/appointment-dates?'.http_build_query($selection))->assertOk()->assertJsonFragment([$date]);
        $this->getJson($base.'/appointment-dates?'.http_build_query(['product_id' => $cut->id, 'barber_user_id' => $other->id]))
            ->assertUnprocessable();
        // 10:30 está ocupado: con dos servicios (60 min) el único cupo continuo es 11:00.
        $this->getJson($base.'/appointment-slots?'.http_build_query($selection + ['date' => $date]))->assertOk()
            ->assertJsonCount(1, 'slots')->assertJsonPath('slots.0.value', $date.' 11:00:00')
            ->assertJsonPath('slots.0.barber_id', $barber->id);
        $this->getJson($base.'/appointment-slots?'.http_build_query(['product_id' => $cut->id, 'barber_user_id' => $barber->id, 'date' => $date]))
            ->assertOk()->assertJsonCount(3, 'slots');

        $booking = $selection + ['customer_external_uuid' => $customer->external_customer_uuid];
        $this->postJson($base.'/appointments', array_replace($booking, ['barber_user_id' => null, 'scheduled_at' => $date.' 11:00:00']))
            ->assertUnprocessable()->assertJsonPath('message', 'Selecciona el peluquero que te atenderá.');
        $this->postJson($base.'/appointments', $booking + ['scheduled_at' => $date.' 10:00:00'])->assertUnprocessable();
        $created = $this->postJson($base.'/appointments', $booking + ['scheduled_at' => $date.' 11:00:00'])->assertCreated();
        $appointment = Appointment::query()->findOrFail($created->json('appointment.id'));
        $this->assertSame('ecommerce', $appointment->source);
        $this->assertSame($barber->id, (int) $appointment->barber_user_id);
        $this->assertSame(60, $appointment->duration_minutes);
        $this->assertEqualsCanonicalizing([$cut->id, $beard->id], $appointment->services->modelKeys());
    }

    public function test_booking_qr_uses_the_local_store_port_outside_production(): void
    {
        $this->seed();
        $admin = User::query()->where('email', 'admin@pos.test')->firstOrFail();
        $admin->company->update(['domain' => 'barberia.test', 'tenant_uuid' => (string) \Illuminate\Support\Str::uuid()]);
        config(['integration.ecommerce_url' => 'http://127.0.0.1:8001']);

        $this->actingAs($admin)->post(route('appointments.booking-code.store'))->assertRedirect();
        $code = \App\Models\AppointmentBookingCode::where('company_id', $admin->company_id)->sole();
        $this->assertSame('http://barberia.test:8001/apartar-cupo/'.$code->token, $code->url);
    }

    public function test_supplier_cannot_be_selected_or_submitted_as_appointment_client(): void
    {
        $this->seed();
        $admin = User::query()->where('email', 'admin@pos.test')->firstOrFail();
        $supplier = Customer::query()->create([
            'company_id' => $admin->company_id,
            'name' => 'Proveedor exclusivo QA',
            'contact_type' => Customer::TYPE_SUPPLIER,
            'is_active' => true,
        ]);

        $this->actingAs($admin)->get(route('appointments.create'))
            ->assertOk()->assertDontSee($supplier->name);
        $this->post(route('appointments.store'), ['customer_id' => $supplier->id])
            ->assertSessionHasErrors('customer_id');
    }

    public function test_administrator_can_define_dynamic_booking_hours(): void
    {
        $this->seed();
        $admin = User::query()->where('email', 'admin@pos.test')->firstOrFail();

        $this->actingAs($admin)->get(route('appointments.schedule.edit'))
            ->assertOk()
            ->assertSee('Horarios disponibles');

        $schedule = [];
        foreach (AppointmentSchedule::dayLabels() as $day => $label) {
            $schedule[$day] = [1 => [
                'starts_at' => '09:00',
                'ends_at' => '18:00',
                'slot_minutes' => 30,
            ]];
        }
        $schedule[1][1] = ['is_open' => true, 'starts_at' => '10:00', 'ends_at' => '11:00', 'slot_minutes' => 30];
        $schedule[1][2] = ['is_open' => true, 'starts_at' => '14:00', 'ends_at' => '15:00', 'slot_minutes' => 30];

        $this->actingAs($admin)->put(route('appointments.schedule.update'), ['schedule' => $schedule])
            ->assertRedirect(route('appointments.schedule.edit'));

        $this->assertDatabaseHas('appointment_schedules', [
            'company_id' => $admin->company_id,
            'day_of_week' => 1,
            'period' => 1,
            'is_open' => true,
            'starts_at' => '10:00',
            'ends_at' => '11:00',
            'slot_minutes' => 30,
        ]);
        $this->assertDatabaseHas('appointment_schedules', [
            'company_id' => $admin->company_id,
            'day_of_week' => 6,
            'period' => 1,
            'is_open' => false,
        ]);

        $monday = Carbon::now()->addWeeks(2)->next(Carbon::MONDAY)->toDateString();
        $slots = app(AppointmentAvailabilityService::class)->slots($admin->company_id, $monday);

        $this->assertSame(['10:00', '10:30', '14:00', '14:30'], $slots->map(fn (Carbon $slot) => $slot->format('H:i'))->all());
    }

    public function test_specific_unavailable_date_removes_all_appointment_slots(): void
    {
        $this->seed();
        $admin = User::query()->where('email', 'admin@pos.test')->firstOrFail();
        $date = Carbon::now()->addWeeks(2)->next(Carbon::MONDAY)->toDateString();

        AppointmentUnavailableDate::create(['company_id' => $admin->company_id, 'unavailable_on' => $date]);

        $this->assertTrue(app(AppointmentAvailabilityService::class)->slots($admin->company_id, $date)->isEmpty());
    }

    public function test_editing_an_appointment_keeps_its_original_time_even_after_it_has_passed(): void
    {
        $this->seed();
        $admin = User::query()->where('email', 'admin@pos.test')->firstOrFail();
        $service = Product::query()->firstOrFail();
        $service->update(['product_type' => Product::TYPE_SERVICE]);
        $customer = Customer::query()->firstOrFail();
        $scheduledAt = now()->subHour()->startOfMinute();
        $appointment = Appointment::create([
            'company_id' => $admin->company_id,
            'branch_id' => $admin->branch_id,
            'customer_id' => $customer->id,
            'product_id' => $service->id,
            'scheduled_at' => $scheduledAt,
            'duration_minutes' => 30,
            'status' => Appointment::STATUS_PENDING,
            'source' => 'ecommerce',
        ]);

        $this->actingAs($admin)
            ->getJson(route('appointments.available-dates', ['except_appointment_id' => $appointment->id]))
            ->assertOk()
            ->assertJsonPath('dates.0', $scheduledAt->toDateString());
        $this->actingAs($admin)
            ->getJson(route('appointments.available-slots', [
                'except_appointment_id' => $appointment->id,
                'date' => $scheduledAt->toDateString(),
            ]))
            ->assertOk()
            ->assertJsonFragment(['value' => $scheduledAt->format('Y-m-d H:i:s')]);
    }

    public function test_appointment_can_be_cancelled_rebooked_invoiced_once_and_reported(): void
    {
        $this->seed();
        $admin = User::query()->where('email', 'admin@pos.test')->firstOrFail();
        CashRegisterSession::create([
            'branch_id' => $admin->branch_id,
            'user_id' => $admin->id,
            'opened_at' => now(),
            'opening_amount' => 0,
            'status' => 'open',
        ]);
        $service = Product::query()->firstOrFail();
        $service->update(['product_type' => Product::TYPE_SERVICE]);
        $customer = Customer::query()->firstOrFail();
        $barber = User::factory()->create([
            'name' => 'Barbero ciclo QA',
            'company_id' => $admin->company_id,
            'branch_id' => $admin->branch_id,
        ])->assignRole('barbero');
        $date = now()->next(Carbon::MONDAY)->toDateString();
        $slot = app(AppointmentAvailabilityService::class)->slots($admin->company_id, $date)->firstOrFail();
        $payload = [
            'branch_id' => $admin->branch_id,
            'customer_id' => $customer->id,
            'product_id' => $service->id,
            'barber_user_id' => $barber->id,
            'scheduled_at' => $slot->toDateTimeString(),
            'duration_minutes' => 30,
            'status' => Appointment::STATUS_CONFIRMED,
        ];

        $this->actingAs($admin)->post(route('appointments.store'), $payload)
            ->assertRedirect(route('appointments.index'))->assertSessionHasNoErrors();
        $cancelled = Appointment::query()->latest('id')->firstOrFail();
        $this->post(route('appointments.cancel', $cancelled))->assertRedirect(route('appointments.index'));
        $this->assertSame(Appointment::STATUS_CANCELLED, $cancelled->fresh()->status);
        $this->post(route('appointments.invoice', $cancelled), ['payment_method' => 'cash'])
            ->assertUnprocessable();

        $this->post(route('appointments.store'), $payload)
            ->assertRedirect(route('appointments.index'))->assertSessionHasNoErrors();
        $appointment = Appointment::query()->latest('id')->firstOrFail();
        $this->get(route('appointments.index'))
            ->assertOk()
            ->assertSee('target="_blank" rel="noopener"', false)
            ->assertSee('appointmentInvoiceBound', false)
            ->assertSee('Abrir ticket');
        $invoiceResponse = $this->actingAs($admin)
            ->postJson(route('appointments.invoice', $appointment), ['payment_method' => 'cash'])
            ->assertOk();
        $this->assertSame(Appointment::STATUS_COMPLETED, $appointment->fresh()->status);

        $sale = Sale::query()->firstOrFail();
        $invoiceResponse->assertJsonPath('ticket_url', route('sales.ticket', $sale));
        $this->assertSame($sale->id, $appointment->fresh()->sale_id);
        $this->actingAs($admin)
            ->post(route('appointments.invoice', $appointment->fresh()), ['payment_method' => 'cash'])
            ->assertRedirect(route('sales.ticket', $sale));
        $this->assertDatabaseCount('sales', 1);
        $this->get(route('reports.barbers', ['from' => $date, 'to' => $date, 'barber_id' => $barber->id]))
            ->assertOk()
            ->assertSee('Barbero ciclo QA')
            ->assertViewHas('rows', fn ($rows) => $rows->count() === 1 && $rows->first()->cuts === 1);

        $service->delete();
        $customer->delete();
        $this->get(route('appointments.index'))
            ->assertOk()
            ->assertSee($customer->name)
            ->assertSee($service->name)
            ->assertSee('Ver factura');
        $this->get(route('sales.ticket', $sale))->assertOk()->assertSee($service->name);
    }

    public function test_invoicing_without_an_open_cash_register_returns_a_visible_json_error(): void
    {
        $this->seed();
        $admin = User::query()->where('email', 'admin@pos.test')->firstOrFail();
        $service = Product::query()->firstOrFail();
        $service->update(['product_type' => Product::TYPE_SERVICE]);
        $customer = Customer::query()->firstOrFail();
        $appointment = Appointment::create([
            'company_id' => $admin->company_id,
            'branch_id' => $admin->branch_id,
            'customer_id' => $customer->id,
            'product_id' => $service->id,
            'scheduled_at' => now()->subHour(),
            'duration_minutes' => 30,
            'status' => Appointment::STATUS_CONFIRMED,
            'source' => 'pos',
        ]);

        $this->actingAs($admin)
            ->postJson(route('appointments.invoice', $appointment), ['payment_method' => 'cash'])
            ->assertStatus(422)
            ->assertJsonPath('message', 'No hay caja abierta para este cajero en la sucursal seleccionada.');
    }
}
