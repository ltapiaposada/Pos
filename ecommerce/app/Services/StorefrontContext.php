<?php

namespace App\Services;

use App\Models\AdministrativeTenant;
use App\Models\Storefront;
use Illuminate\Http\Request;

/** Contexto de una tienda pública, aislado por dominio y compañía. */
class StorefrontContext
{
    /** @return array{company: AdministrativeTenant, storefront: Storefront, preview: bool, palette: array<string, string>} */
    public function fromRequest(Request $request): array
    {
        $company = AdministrativeTenant::query()
            ->where('domain', rtrim(mb_strtolower($request->getHost()), '.'))
            ->where('status', 'active')
            ->firstOrFail();

        return $this->forCompany($company, false);
    }

    /** @return array{company: AdministrativeTenant, storefront: Storefront, preview: bool, palette: array<string, string>} */
    public function preview(Request $request, int $companyId): array
    {
        $company = AdministrativeTenant::query()
            ->whereKey($companyId)
            ->where('domain', rtrim(mb_strtolower($request->getHost()), '.'))
            ->where('status', 'active')
            ->firstOrFail();

        return $this->forCompany($company, true);
    }

    /** @return array{company: AdministrativeTenant, storefront: Storefront, preview: bool, palette: array<string, string>} */
    private function forCompany(AdministrativeTenant $company, bool $preview): array
    {
        abort_unless(
            app(AdministrativeAccessService::class)->canUseStorefront($company),
            402,
            'La tienda no está habilitada o su suscripción no está pagada.'
        );

        $storefront = Storefront::query()->where('company_id', $company->id)->first();
        abort_unless($storefront && ($preview || $storefront->status === 'enabled'), 404);

        return compact('company', 'storefront', 'preview') + ['palette' => $this->palette($company)];
    }

    /** @return array<string, string> */
    private function palette(AdministrativeTenant $company): array
    {
        $fallback = [
            'key' => 'violeta', 'name' => 'Índigo ejecutivo', 'primary' => '#4F46E5',
            'primary_hover' => '#3730A3', 'primary_dark' => '#4F46E5',
            'secondary' => '#EEF2FF', 'accent' => '#E0E7FF',
        ];
        if (app()->environment('testing')) {
            return $fallback;
        }

        try {
            return array_replace($fallback, app(PosApiClient::class)->storefrontTheme($company->tenant_uuid));
        } catch (\Throwable $exception) {
            report($exception);

            return $fallback;
        }
    }
}
