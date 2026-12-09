<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        $role = Role::query()->where('company_id', 0)->where('name', 'barbero')->where('guard_name', 'web')->first();
        if ($role) {
            $role->givePermissionTo(
                Permission::findOrCreate('open_cash_register', 'web'),
                Permission::findOrCreate('close_cash_register', 'web'),
            );
        }
    }

    public function down(): void
    {
        $role = Role::query()->where('company_id', 0)->where('name', 'barbero')->where('guard_name', 'web')->first();
        if ($role) {
            $role->permissions()->detach(Permission::query()->where('guard_name', 'web')
                ->whereIn('name', ['open_cash_register', 'close_cash_register'])->pluck('id'));
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }
    }
};
