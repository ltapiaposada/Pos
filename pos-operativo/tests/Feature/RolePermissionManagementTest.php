<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CompanySubscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class RolePermissionManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_authorized_user_can_create_a_role_with_permissions(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $manageUsers = Permission::findOrCreate('manage_users', 'web');
        $manageAppointments = Permission::findOrCreate('manage_appointments', 'web');
        $admin = Role::findOrCreate('admin', 'web');
        $admin->givePermissionTo($manageUsers);
        $company = $this->activeCompany('Barbería de prueba');
        $user = User::factory()->create(['company_id' => $company->id]);
        $user->assignRole($admin);

        $this->actingAs($user)
            ->post(route('security.roles.store'), [
                'name' => 'Recepción',
                'permissions' => ['manage_appointments'],
            ])
            ->assertRedirect(route('security.roles.index'))
            ->assertSessionHas('status', 'El rol Recepción fue creado correctamente.');

        $role = Role::query()->where('company_id', $company->id)->where('name', 'Recepción')->firstOrFail();
        $this->assertTrue($role->hasPermissionTo($manageAppointments));
    }

    public function test_a_role_name_must_be_unique(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $manageUsers = Permission::findOrCreate('manage_users', 'web');
        $admin = Role::findOrCreate('admin', 'web');
        $admin->givePermissionTo($manageUsers);
        $company = $this->activeCompany('Barbería de prueba');
        $user = User::factory()->create(['company_id' => $company->id]);
        $user->assignRole($admin);

        $this->actingAs($user)->post(route('security.roles.store'), ['name' => 'Recepción'])
            ->assertSessionDoesntHaveErrors();

        $this->actingAs($user)
            ->from(route('security.roles.index'))
            ->post(route('security.roles.store'), ['name' => 'Recepción'])
            ->assertRedirect(route('security.roles.index'))
            ->assertSessionHasErrors('name');
    }

    public function test_custom_roles_are_private_and_names_can_be_reused_by_other_companies(): void
    {
        $permission = Permission::findOrCreate('manage_users', 'web');
        $admin = Role::findOrCreate('admin', 'web');
        $admin->givePermissionTo($permission);
        $companyA = $this->activeCompany('Empresa A');
        $companyB = $this->activeCompany('Empresa B');
        $userA = User::factory()->create(['company_id' => $companyA->id])->assignRole($admin);
        $userB = User::factory()->create(['company_id' => $companyB->id])->assignRole($admin);
        $this->actingAs($userA)->post(route('security.roles.store'), ['name' => 'Recepción privada'])
            ->assertSessionDoesntHaveErrors();
        $role = Role::query()->where('company_id', $companyA->id)->firstOrFail();

        $this->actingAs($userB)->get(route('security.roles.index'))->assertOk()->assertDontSee('Recepción privada');
        $this->get(route('security.users.create'))->assertOk()->assertDontSee('Recepción privada');
        $this->post(route('security.users.store'), [
            'name' => 'Operador',
            'email' => 'operador@example.test',
            'password' => 'ficticia-123',
            'password_confirmation' => 'ficticia-123',
            'roles' => ['Recepción privada', 'customer'],
        ])->assertSessionHasErrors(['roles.0', 'roles.1']);
        $this->put(route('security.roles.update', $role), [])->assertNotFound();
        $this->put(route('security.roles.update', $admin), [])->assertNotFound();
        $this->post(route('security.roles.store'), ['name' => 'Recepción privada'])->assertSessionDoesntHaveErrors();

        $this->assertSame(2, Role::query()->where('name', 'Recepción privada')->count());
    }

    public function test_barbershop_role_configuration_hides_other_business_modules_and_uses_spanish_labels(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $manageUsers = Permission::findOrCreate('manage_users', 'web');
        Permission::findOrCreate('manage_optometry_orders', 'web');
        Permission::findOrCreate('manage_restaurant', 'web');
        Permission::findOrCreate('manage_ecommerce_orders', 'web');
        Permission::findOrCreate('manage_purchases', 'web');
        $admin = Role::findOrCreate('admin', 'web');
        $admin->givePermissionTo($manageUsers);
        $user = User::factory()->create();
        $user->assignRole($admin);

        $this->actingAs($user)
            ->get(route('security.roles.index'))
            ->assertOk()
            ->assertSee('Gestionar compras')
            ->assertDontSee('manage_optometry_orders')
            ->assertDontSee('manage_restaurant')
            ->assertDontSee('manage_ecommerce_orders');
    }

    public function test_customer_role_is_not_exposed_or_editable_from_operational_role_management(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $manageUsers = Permission::findOrCreate('manage_users', 'web');
        $admin = Role::findOrCreate('admin', 'web');
        $admin->givePermissionTo($manageUsers);
        $customer = Role::findOrCreate('customer', 'web');
        $user = User::factory()->create();
        $user->assignRole($admin);

        $this->actingAs($user)
            ->get(route('security.roles.index'))
            ->assertOk()
            ->assertDontSee('Rol: customer');

        $this->actingAs($user)
            ->put(route('security.roles.update', $customer), [])
            ->assertNotFound();
    }

    private function activeCompany(string $name): Company
    {
        $company = Company::query()->create(['name' => $name, 'status' => Company::STATUS_ACTIVE]);
        CompanySubscription::withoutGlobalScopes()->create([
            'company_id' => $company->id,
            'plan_type' => 'pos',
            'billing_period' => 'monthly',
            'start_date' => now()->subDay()->toDateString(),
            'end_date' => now()->addMonth()->toDateString(),
            'status' => CompanySubscription::STATUS_ACTIVE,
            'payment_status' => CompanySubscription::PAYMENT_STATUS_PAID,
        ]);

        return $company;
    }
}
