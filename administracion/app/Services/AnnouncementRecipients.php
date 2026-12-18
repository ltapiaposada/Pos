<?php

namespace App\Services;

use App\Models\PlatformService;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Resuelve los destinatarios de las novedades del sistema: únicamente el
 * propietario (administrador principal) de cada compañía activa que tenga
 * contratado alguno de los servicios elegidos. Nunca empleados ni clientes finales.
 */
class AnnouncementRecipients
{
    /**
     * @param  array<int, string>|null  $serviceSlugs  null o vacío = todos los servicios
     * @return Collection<int, array{email: string, name: ?string, companies: array<int, string>}>
     */
    public function resolve(?array $serviceSlugs): Collection
    {
        $slugs = empty($serviceSlugs)
            ? PlatformService::query()->pluck('slug')->all()
            : array_values($serviceSlugs);

        if ($slugs === []) {
            return collect();
        }

        $today = now()->toDateString();

        // El tipo de negocio (barbería, óptica, POS…) sale solo de la suscripción vigente:
        // todas las compañías tienen el acceso «pos» habilitado, así que ese permiso no
        // distingue una barbería de una óptica. Los complementos (E-commerce) sí cuentan
        // cuando están habilitados aunque no tengan suscripción propia.
        $posSlugs = PlatformService::query()->forPos()->pluck('slug')->all();
        $entitlementSlugs = array_values(array_diff($slugs, $posSlugs, array_keys(PlatformService::POS_PROFILES)));

        return Tenant::query()
            ->where('status', 'active')
            ->whereNotNull('primary_admin_email')
            ->where('primary_admin_email', '!=', '')
            ->where(fn (Builder $company) => $company
                ->whereHas('subscriptions', fn (Builder $subscription) => $subscription
                    ->where('status', 'active')
                    ->where(fn (Builder $q) => $q->whereNull('ends_at')->orWhereDate('ends_at', '>=', $today))
                    ->whereHas('service', fn (Builder $service) => $service->whereIn('slug', $slugs)))
                ->when($entitlementSlugs !== [], fn (Builder $q) => $q->orWhereHas('entitlements', fn (Builder $entitlement) => $entitlement
                    ->where('status', 'enabled')
                    ->whereIn('service', $entitlementSlugs))))
            ->orderBy('name')
            ->get(['id', 'name', 'primary_admin_name', 'primary_admin_email'])
            ->filter(fn (Tenant $company) => filter_var(trim($company->primary_admin_email), FILTER_VALIDATE_EMAIL))
            ->groupBy(fn (Tenant $company) => mb_strtolower(trim($company->primary_admin_email)))
            ->map(fn (Collection $companies, string $email) => [
                'email' => $email,
                'name' => $companies->first()->primary_admin_name,
                'companies' => $companies->pluck('name')->all(),
            ])
            ->values();
    }

    /** @return array<string, int> conteo de propietarios por slug de servicio */
    public function countsByService(Collection $services): array
    {
        return $services->mapWithKeys(fn (PlatformService $service) => [
            $service->slug => $this->resolve([$service->slug])->count(),
        ])->all();
    }
}
