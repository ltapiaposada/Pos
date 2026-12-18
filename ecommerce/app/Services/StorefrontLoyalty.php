<?php

namespace App\Services;

use App\Models\AdministrativeTenant;
use Illuminate\Support\Facades\Cache;

/**
 * Programa de fidelización configurado en el POS (estrellas y referidos),
 * con una caché de un minuto para no consultar el POS en cada página de la tienda.
 */
class StorefrontLoyalty
{
    public function __construct(private readonly PosApiClient $pos)
    {
    }

    /** @return array{stars: ?array, referrals: ?array}|null  null si el POS no respondió. */
    public function program(AdministrativeTenant $company): ?array
    {
        try {
            return Cache::remember(
                "storefront:loyalty-program:{$company->id}",
                now()->addMinute(),
                fn () => $this->normalize($this->pos->loyaltyProgram($company->tenant_uuid))
            );
        } catch (\Throwable $exception) {
            report($exception);

            return null;
        }
    }

    /** Quién invita con un código de referido; null si el enlace no es válido. */
    public function invite(AdministrativeTenant $company, ?string $code): ?array
    {
        $code = trim((string) $code);
        if ($code === '' || ! preg_match('/^[A-Za-z0-9]{4,16}$/', $code)) {
            return null;
        }

        try {
            return ['code' => $code] + $this->pos->referralInvite($company->tenant_uuid, $code);
        } catch (\Illuminate\Http\Client\RequestException $exception) {
            if ($exception->response->status() !== 404) {
                report($exception);
            }
        } catch (\Throwable $exception) {
            report($exception);
        }

        return null;
    }

    public static function inviteSessionKey(int $companyId): string
    {
        return "ecommerce.referral.{$companyId}";
    }

    public function isActive(?array $program): bool
    {
        return ! empty($program['stars']) || ! empty($program['referrals']);
    }

    private function normalize(array $program): array
    {
        return [
            'stars' => is_array($program['stars'] ?? null) ? $program['stars'] : null,
            'referrals' => is_array($program['referrals'] ?? null) ? $program['referrals'] : null,
        ];
    }
}
