<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('appointments') && ! Schema::hasColumn('appointments', 'barber_user_id')) {
            Schema::table('appointments', function (Blueprint $table): void {
                $table->foreignId('barber_user_id')->nullable()->after('created_by_user_id')
                    ->constrained('users')->nullOnDelete();
                $table->index(['company_id', 'barber_user_id', 'scheduled_at']);
            });
        }

        if (Schema::hasTable('permissions') && Schema::hasTable('roles')) {
            app(PermissionRegistrar::class)->forgetCachedPermissions();
            foreach (['manage_appointments', 'create_sale', 'view_barber_reports'] as $permission) {
                Permission::findOrCreate($permission, 'web');
            }
            $barber = Role::findOrCreate('barbero', 'web');
            $barber->syncPermissions([
                'manage_appointments',
                'create_sale',
                'view_barber_reports',
            ]);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('appointments') && Schema::hasColumn('appointments', 'barber_user_id')) {
            Schema::table('appointments', function (Blueprint $table): void {
                $table->dropIndex(['company_id', 'barber_user_id', 'scheduled_at']);
                $table->dropConstrainedForeignId('barber_user_id');
            });
        }
    }
};
