<?php

use App\Models\User;
use App\Support\OperationalAccess;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('roles', function (Blueprint $table) {
            $table->unsignedBigInteger('company_id')->default(0);
            $table->unique(['company_id', 'name', 'guard_name'], 'roles_company_name_guard_unique');
            $table->dropUnique(['name', 'guard_name']);
        });

        DB::transaction(function () {
            $roles = DB::table('roles')->whereNotIn('name', [...OperationalAccess::BASE_ROLES, 'customer'])->get();
            $userType = (new User)->getMorphClass();

            foreach ($roles as $role) {
                $assignments = DB::table('model_has_roles')->where('role_id', $role->id)
                    ->where('model_type', $userType);
                $owners = DB::table('users')->whereIn('id', (clone $assignments)->select('model_id'))
                    ->where('company_id', '>', 0)->distinct()->orderBy('company_id')->pluck('company_id');

                // Leave unassigned legacy roles intact and hidden when ownership cannot be inferred.
                if ($owners->isEmpty()) {
                    continue;
                }

                DB::table('roles')->where('id', $role->id)->update(['company_id' => $owners->first()]);
                $permissions = DB::table('role_has_permissions')->where('role_id', $role->id)->pluck('permission_id');
                foreach ($owners->skip(1) as $owner) {
                    $copy = (array) $role;
                    unset($copy['id']);
                    $copy['company_id'] = $owner;
                    $copyId = DB::table('roles')->insertGetId($copy);
                    foreach ($permissions as $permission) {
                        DB::table('role_has_permissions')->insert(['role_id' => $copyId, 'permission_id' => $permission]);
                    }
                    (clone $assignments)->whereIn('model_id', DB::table('users')->select('id')->where('company_id', $owner))
                        ->update(['role_id' => $copyId]);
                }
            }
        });

        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
