<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            'manage_users',
            'manage_settings',
            'manage_products',
            'manage_categories',
            'manage_branches',
            'manage_customers',
            'manage_inventory',
            'view_reports',
            'open_cash_register',
            'close_cash_register',
            'record_cash_movement',
            'create_sale',
            'apply_discount',
            'apply_high_discount',
            'void_sale',
            'process_return',
            'manage_purchases',
            'manage_accounting',
            'manage_ecommerce_orders',
            'manage_appointments',
            'manage_restaurant',
            'manage_restaurant_kitchen',
            'manage_optometry_patients',
            'manage_optometry_records',
            'manage_optometry_orders',
            'view_barber_reports',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        $admin = Role::firstOrCreate(['name' => 'admin']);
        $supervisor = Role::firstOrCreate(['name' => 'supervisor']);
        $cashier = Role::firstOrCreate(['name' => 'cashier']);
        $customer = Role::firstOrCreate(['name' => 'customer']);
        $barber = Role::firstOrCreate(['name' => 'barbero']);

        $admin->syncPermissions($permissions);
        $supervisor->syncPermissions([
            'manage_products',
            'manage_categories',
            'manage_branches',
            'manage_customers',
            'manage_inventory',
            'view_reports',
            'open_cash_register',
            'close_cash_register',
            'record_cash_movement',
            'create_sale',
            'apply_discount',
            'apply_high_discount',
            'void_sale',
            'process_return',
            'manage_purchases',
            'manage_accounting',
            'manage_ecommerce_orders',
            'manage_appointments',
            'manage_restaurant',
            'manage_restaurant_kitchen',
            'manage_optometry_patients',
            'manage_optometry_records',
            'manage_optometry_orders',
        ]);
        $cashier->syncPermissions([
            'open_cash_register',
            'close_cash_register',
            'record_cash_movement',
            'create_sale',
            'apply_discount',
            'manage_restaurant',
            'manage_restaurant_kitchen',
            'manage_optometry_orders',
        ]);
        $customer->syncPermissions([]);
        $barber->syncPermissions([
            'manage_appointments',
            'create_sale',
            'view_barber_reports',
            'open_cash_register',
            'close_cash_register',
        ]);
    }
}
