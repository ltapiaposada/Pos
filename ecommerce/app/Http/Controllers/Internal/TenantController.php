<?php

namespace App\Http\Controllers\Internal;

use App\Http\Controllers\Controller;
use App\Models\AdministrativeTenant;
use App\Models\Storefront;
use App\Services\AdministrativeAccessService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TenantController extends Controller
{
    public function provision(Request $request): JsonResponse
    {
        $data = $request->validate([
            'tenant_uuid' => ['required', 'uuid'],
            'name' => ['required', 'string', 'max:255'],
            // This value is exclusively the public storefront host, e.g. empresa.tudominio.com.
            'domain' => ['nullable', 'string', 'max:255'],
        ]);

        $tenant = AdministrativeTenant::where('tenant_uuid', $data['tenant_uuid'])->firstOrFail();
        abort_unless(app(AdministrativeAccessService::class)->canUseStorefront($tenant), 422, 'E-commerce debe estar habilitado y el plan principal de POS u Óptica debe estar activo y pagado antes de aprovisionar la tienda.');

        abort_unless(filled($tenant->domain), 422, 'Registra el dominio de la compañía en Administración.');

        Storefront::updateOrCreate(
            ['company_id' => $tenant->id],
            ['domain' => mb_strtolower($tenant->domain), 'status' => 'enabled']
        );

        return response()->json(['tenant_uuid' => $tenant->tenant_uuid], 201);
    }

    public function updateStorefront(Request $request, string $tenantUuid): JsonResponse
    {
        $data = $request->validate([
            'domain' => ['required', 'string', 'max:255'],
            'status' => ['required', 'in:enabled,suspended'],
            'flat_shipping' => ['nullable', 'numeric', 'min:0'],
            'coupons' => ['nullable', 'array'],
        ]);
        $tenant = AdministrativeTenant::where('tenant_uuid', $tenantUuid)->firstOrFail();
        abort_unless(filled($tenant->domain) && mb_strtolower($data['domain']) === mb_strtolower($tenant->domain), 422, 'El dominio debe coincidir con el registrado en Administración.');
        $storefront = Storefront::updateOrCreate(
            ['company_id' => $tenant->id],
            [
                'domain' => mb_strtolower($data['domain']),
                'status' => $data['status'],
                'flat_shipping' => $data['flat_shipping'] ?? 0,
                'coupons' => $data['coupons'] ?? [],
            ]
        );

        return response()->json(['tenant_uuid' => $tenant->tenant_uuid, 'domain' => $storefront->domain, 'status' => $storefront->status]);
    }
}
