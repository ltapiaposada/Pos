<?php

namespace App\Support;

use App\Services\SubscriptionAccessService;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class OperationalAccess
{
    public const BASE_ROLES = ['admin', 'supervisor', 'cashier', 'barbero'];

    public static function roles()
    {
        $companyId = CompanyContext::authenticatedCompanyId() ?? 0;
        $baseRoles = CompanyContext::isPosService() || CompanyContext::activeService() === null
            ? self::BASE_ROLES
            : array_diff(self::BASE_ROLES, ['barbero']);

        return Role::query()->where('guard_name', 'web')->where(function ($query) use ($companyId, $baseRoles) {
            $query->where(fn ($base) => $base->where('company_id', 0)->whereIn('name', $baseRoles));
            if ($companyId > 0) {
                $query->orWhere('company_id', $companyId);
            }
        });
    }

    public static function permissions()
    {
        $exclude = [];
        $company = CompanyContext::user()?->company;
        if (! $company || ! app(SubscriptionAccessService::class)->canUseService($company, 'ecommerce')) {
            $exclude[] = 'manage_ecommerce_orders';
        }
        if (! CompanyContext::isOpticService()) {
            array_push($exclude, 'manage_optometry_patients', 'manage_optometry_records', 'manage_optometry_orders');
        }
        if (CompanyContext::isOpticService() || CompanyContext::isRestaurantService()) {
            $exclude[] = 'view_barber_reports';
        }
        if (CompanyContext::isRestaurantService()) {
            $exclude[] = 'manage_appointments';
        } else {
            array_push($exclude, 'manage_restaurant', 'manage_restaurant_kitchen');
        }

        return Permission::query()->where('guard_name', 'web')->whereNotIn('name', $exclude);
    }
}
