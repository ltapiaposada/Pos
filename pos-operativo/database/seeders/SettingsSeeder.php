<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingsSeeder extends Seeder
{
    public function run(?int $companyId = null): void
    {
        $companyId ??= Company::query()->orderBy('id')->value('id');
        if ($companyId === null) {
            return;
        }

        $current = Setting::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('key', 'business')
            ->first()?->value ?? [];
        $default = [
            'currency' => config('pos.default_currency'),
            'ecommerce_flat_shipping' => (float) config('pos.ecommerce_flat_shipping', 0),
            'ecommerce_coupons' => (array) config('pos.ecommerce_coupons', []),
            'allow_negative_stock' => false,
        ];

        Setting::query()->updateOrCreate(
            ['company_id' => $companyId, 'key' => 'business'],
            ['value' => array_merge($default, is_array($current) ? $current : [])]
        );
    }
}
