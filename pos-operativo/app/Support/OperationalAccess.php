<?php

namespace App\Support;

use App\Services\SubscriptionAccessService;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class OperationalAccess
{
    public const BASE_ROLES = ['admin', 'supervisor', 'cashier'];

    public static function roles()
    {
        $companyId = CompanyContext::authenticatedCompanyId() ?? 0;
        $baseRoles = self::BASE_ROLES;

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

        return Permission::query()->where('guard_name', 'web')->whereNotIn('name', $exclude);
    }
}
