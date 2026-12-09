<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\CashRegisterSession;
use App\Models\Company;
use App\Models\CompanySubscription;
use App\Models\CompanyType;
use App\Models\Customer;
use App\Models\MedicalOrder;
use App\Models\OptometryPatientProfile;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use App\Services\AppointmentAvailabilityService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class OptometryModuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_pos_company_cannot_access_optometry_routes(): void
    {
        $this->seed();
        $user = User::where('email', 'admin@pos.test')->firstOrFail();

        $this->actingAs($user)
            ->get(route('optometry.patients.index'))
            ->assertForbidden();
    }

    public function test_pos_subscription_does_not_expose_or_accept_medical_orders_in_pos(): void
    {
        $this->seed();
        $user = User::where('email', 'admin@pos.test')->firstOrFail();

        $this->actingAs($user)
            ->get(route('pos.index'))
            ->assertOk()
            ->assertDontSee('Orden medica');

        $this->actingAs($user)
            ->post(route('pos.checkout'), [
                'branch_id' => $user->branch_id,
                'customer_id' => Customer::query()->value('id'),
                'medical_order_id' => 1,
                'items' => [
                    [
                        'product_id' => 1,
                        'quantity' => 1,
                        'unit_price' => 1.20,
                    ],
                ],
                'payments' => [
                    [
                        'method' => 'cash',
                        'amount' => 1.39,
                    ],
                ],
            ])
            ->assertSessionHasErrors('medical_order_id');
    }

    public function test_optic_company_can_manage_records_print_and_use_order_in_sale(): void
    {
        $this->seed();
        $user = User::where('email', 'admin@pos.test')->firstOrFail();
        $this->markUserCompanyAsOptic($user);

        CashRegisterSession::create([
            'branch_id' => $user->branch_id,
            'user_id' => $user->id,
            'opened_at' => now(),
            'opening_amount' => 50,
            'status' => 'open',
        ]);

        $this->actingAs($user)
            ->post(route('optometry.patients.store'), [
                'name' => 'Paciente Optico',
                'document' => 'OPT-001',
                'email' => 'paciente@optic.test',
                'phone' => '3000000',
                'address' => 'Calle 1',
                'is_active' => 1,
                'birth_date' => '1990-01-01',
                'gender' => 'female',
                'occupation' => 'Disenadora',
                'emergency_contact_name' => 'Contacto Uno',
                'emergency_contact_phone' => '3111111',
                'allergies' => 'Ninguna',
                'systemic_history' => 'Sin antecedentes',
                'ocular_history' => 'Usa gafas',
            ])
            ->assertRedirect();

        $patient = Customer::where('document', 'OPT-001')->firstOrFail();
        $this->assertDatabaseHas('optometry_patient_profiles', [
            'customer_id' => $patient->id,
            'occupation' => 'Disenadora',
        ]);

        $this->actingAs($user)
            ->post(route('optometry.records.store'), [
                'customer_id' => $patient->id,
                'examined_at' => now()->format('Y-m-d H:i:s'),
                'reason_for_consultation' => 'Vision borrosa de lejos',
                'medical_history' => 'Sin hallazgos relevantes',
                'ocular_history' => 'Uso previo de lentes',
                'examination' => 'Examen basico completado',
                'diagnosis' => 'Miopia simple',
                'treatment_plan' => 'Formula y seguimiento',
                'observations' => 'Control en seis meses',
                'professional_name' => 'Dra. Optica',
                'professional_license' => 'RP-123',
                'previous_rx_od' => '-1.00',
                'av_sc_vl_od' => '20/80',
                'final_rx_od' => '-0.75',
                'pupillary_distance' => '62',
                'lens_type' => 'Monofocal',
            ])
            ->assertRedirect();

        $record = \App\Models\ClinicalRecord::query()->firstOrFail();

        $this->actingAs($user)
            ->get(route('optometry.orders.create', ['clinical_record_id' => $record->id]))
            ->assertOk()
            ->assertViewHas('selectedPatientId', $patient->id)
            ->assertViewHas('selectedClinicalRecordId', $record->id);

        $this->actingAs($user)
            ->post(route('optometry.orders.store'), [
                'customer_id' => $patient->id,
                'clinical_record_id' => $record->id,
                'ordered_at' => now()->format('Y-m-d H:i:s'),
                'status' => MedicalOrder::STATUS_ACTIVE,
                'prescription_details' => 'Lente monofocal, formula base',
                'usage_instructions' => 'Uso permanente',
                'observations' => 'Montura liviana',
                'professional_name' => 'Dra. Optica',
                'professional_license' => 'RP-123',
                'sphere_od' => '-0.75',
                'sphere_oi' => '-0.50',
                'cylinder_od' => '-0.25',
                'axis_od' => '90',
                'pupillary_distance' => '62',
                'lens_type' => 'Monofocal',
                'diagnosis' => 'Miopía simple',
            ])
            ->assertRedirect();

        $order = MedicalOrder::query()->firstOrFail();

        $this->actingAs($user)->get(route('optometry.records.print', $record))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->actingAs($user)->get(route('optometry.orders.print', $order))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->actingAs($user)->get(route('optometry.records.pdf', $record))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->actingAs($user)->get(route('optometry.orders.pdf', $order))->assertOk()->assertHeader('content-type', 'application/pdf');

        $service = Product::query()->firstOrFail();
        $service->update(['product_type' => Product::TYPE_SERVICE]);
        $scheduledAt = null;
        foreach (range(1, 14) as $daysAhead) {
            $slot = app(AppointmentAvailabilityService::class)->slots($user->company_id, now()->addDays($daysAhead))->first();
            if ($slot) {
                $scheduledAt = $slot;
                break;
            }
        }
        $this->assertNotNull($scheduledAt);
        $this->actingAs($user)
            ->post(route('appointments.store'), [
                'branch_id' => $user->branch_id,
                'customer_id' => $patient->id,
                'product_id' => $service->id,
                'scheduled_at' => $scheduledAt->format('Y-m-d H:i:s'),
                'duration_minutes' => 45,
                'status' => 'confirmed',
                'notes' => 'Reserva de control visual',
            ])
            ->assertRedirect(route('appointments.index'));
        $this->assertDatabaseHas('appointments', [
            'customer_id' => $patient->id,
            'product_id' => $service->id,
            'status' => 'confirmed',
        ]);
        $this->actingAs($user)->get(route('pos.index'))->assertOk();

        $this->actingAs($user)
            ->post(route('pos.checkout'), [
                'branch_id' => $user->branch_id,
                'customer_id' => $patient->id,
                'medical_order_id' => $order->id,
                'items' => [
                    [
                        'product_id' => 1,
                        'quantity' => 1,
                        'unit_price' => 1.20,
                    ],
                ],
                'payments' => [
                    [
                        'method' => 'cash',
                        'amount' => 1.39,
                    ],
                ],
            ])
            ->assertRedirect();

        $sale = Sale::query()->firstOrFail();
        $this->assertSame($order->id, $sale->medical_order_id);
        $this->assertSame(MedicalOrder::STATUS_USED, $order->fresh()->status);
    }

    public function test_ecommerce_customer_is_available_as_an_optometry_patient(): void
    {
        $this->seed();
        $user = User::where('email', 'admin@pos.test')->firstOrFail();
        $this->markUserCompanyAsOptic($user);
        $customer = Customer::query()->create([
            'company_id' => $user->company_id,
            'external_customer_uuid' => '018f0a50-7ec4-7e72-b7d1-0c4f2a8f4f1e',
            'name' => 'Cliente tienda virtual',
            'email' => 'cliente-tienda@example.test',
            'contact_type' => Customer::TYPE_PERSON,
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->get(route('optometry.patients.index'))
            ->assertOk()
            ->assertSee('Cliente tienda virtual');
        $this->actingAs($user)
            ->get(route('optometry.records.create'))
            ->assertOk()
            ->assertSee('Cliente tienda virtual');
        $this->actingAs($user)
            ->get(route('optometry.orders.create'))
            ->assertOk()
            ->assertSee('Cliente tienda virtual');
        $this->actingAs($user)
            ->get(route('optometry.patients.edit', $customer))
            ->assertOk();

        $this->assertDatabaseHas('optometry_patient_profiles', ['customer_id' => $customer->id]);
    }

    public function test_optometry_module_respects_company_scope(): void
    {
        $this->seed(RolePermissionSeeder::class);
        [$companyA, $branchA] = $this->makeCompanyContext('optic', 'Optica A');
        [$companyB, $branchB] = $this->makeCompanyContext('optic', 'Optica B');
        $userA = $this->makeUser($companyA, $branchA, 'optic-a@test.local', 'admin');

        CompanySubscription::withoutGlobalScopes()->create([
            'company_id' => $companyA->id,
            'plan_type' => 'optic',
            'billing_period' => 'monthly',
            'start_date' => now()->subDays(2)->toDateString(),
            'end_date' => now()->addDays(20)->toDateString(),
            'status' => CompanySubscription::STATUS_ACTIVE,
            'payment_status' => CompanySubscription::PAYMENT_STATUS_PAID,
        ]);

        $foreignPatient = Customer::withoutGlobalScopes()->create([
            'company_id' => $companyB->id,
            'name' => 'Paciente B',
            'document' => 'PB-1',
            'contact_type' => Customer::TYPE_PERSON,
            'is_active' => true,
        ]);

        OptometryPatientProfile::withoutGlobalScopes()->create([
            'company_id' => $companyB->id,
            'customer_id' => $foreignPatient->id,
        ]);

        $this->actingAs($userA)
            ->post(route('optometry.records.store'), [
                'customer_id' => $foreignPatient->id,
                'examined_at' => now()->format('Y-m-d H:i:s'),
                'reason_for_consultation' => 'No debe pasar',
            ])
            ->assertSessionHasErrors('customer_id');
    }

    private function makeCompanyContext(string $slug, string $name): array
    {
        $type = CompanyType::query()->firstOrCreate(
            ['slug' => $slug],
            [
                'name' => $name,
                'features' => ['patients', 'optical_prescriptions', 'sales'],
                'is_active' => true,
            ]
        );

        $company = Company::query()->create([
            'name' => $name,
            'company_type_id' => $type->id,
            'status' => Company::STATUS_ACTIVE,
        ]);

        $branch = Branch::withoutGlobalScopes()->create([
            'company_id' => $company->id,
            'name' => 'Principal',
            'code' => 'OP-'.$company->id,
        ]);

        return [$company, $branch];
    }

    private function makeUser(Company $company, Branch $branch, string $email, string $role): User
    {
        $user = User::query()->create([
            'company_id' => $company->id,
            'branch_id' => $branch->id,
            'name' => 'Usuario Optica',
            'email' => $email,
            'password' => Hash::make('password'),
        ]);

        $user->assignRole($role);

        return $user;
    }

    private function markUserCompanyAsOptic(User $user): void
    {
        $type = CompanyType::query()->firstOrCreate(
            ['slug' => 'optic'],
            [
                'name' => 'Optica',
                'features' => ['patients', 'optical_prescriptions', 'sales'],
                'is_active' => true,
            ]
        );

        $user->company()->update([
            'company_type_id' => $type->id,
        ]);

        CompanySubscription::withoutGlobalScopes()
            ->where('company_id', $user->company_id)
            ->whereIn('status', [
                CompanySubscription::STATUS_ACTIVE,
                CompanySubscription::STATUS_PENDING_PAYMENT,
            ])
            ->update([
                'plan_type' => 'optic',
                'status' => CompanySubscription::STATUS_ACTIVE,
                'payment_status' => CompanySubscription::PAYMENT_STATUS_PAID,
            ]);

        $user->unsetRelation('company');
        $user->refresh();
    }
}
