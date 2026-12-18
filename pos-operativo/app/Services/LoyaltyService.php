<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Customer;
use App\Models\CustomerReferral;
use App\Models\LoyaltyReward;
use App\Models\LoyaltySetting;
use App\Models\LoyaltyStar;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use App\Support\CompanyContext;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Programa de fidelización: estrellas por servicio y premios por referidos.
 */
class LoyaltyService
{
    public function settings(int $companyId): LoyaltySetting
    {
        return LoyaltySetting::forCompany($companyId);
    }

    /** Este POS es solo para comercio: no hay estrellas por servicio, solo el programa de referidos. */
    public function supportsStars(?Company $company = null): bool
    {
        return false;
    }

    public function supportsReferrals(?Company $company = null): bool
    {
        return $this->serviceFor($company) === CompanyContext::SERVICE_POS;
    }

    /**
     * Servicio contratado por la compañía. Con un usuario de esa compañía en sesión se respeta
     * el plan que eligió; en la API o en pedidos de la tienda se usa la suscripción vigente.
     */
    private function serviceFor(?Company $company): ?string
    {
        $user = CompanyContext::user();
        if ($user && (! $company || (int) $user->company_id === (int) $company->id)) {
            return CompanyContext::activeService($company);
        }
        if (! $company) {
            return null;
        }

        $service = app(SubscriptionAccessService::class)->paidActiveSubscriptionsForCompany($company)->first()?->plan_type
            ?? $company->companyType?->slug;

        return is_string($service) && trim($service) !== '' ? mb_strtolower(trim($service)) : null;
    }

    /** Reglas del programa que se muestran a los clientes en la tienda virtual. */
    public function publicProgram(Company $company): array
    {
        $settings = $this->settings((int) $company->id);
        $starsActive = $settings->stars_enabled && $this->supportsStars($company);
        $referralsActive = $settings->referrals_enabled && $this->supportsReferrals($company);

        return [
            'stars' => $starsActive ? [
                'required' => (int) $settings->stars_required,
                'reward_title' => $settings->star_reward_title,
                'stars_validity_days' => $settings->stars_validity_days,
                'reward_validity_days' => $settings->star_reward_validity_days,
                'services' => $this->qualifyingServicesQuery($settings)
                    ->withoutGlobalScopes()
                    ->where('company_id', $company->id)
                    ->where('is_active', true)
                    ->orderBy('name')
                    ->pluck('name')
                    ->values()
                    ->all(),
                'all_services' => $settings->qualifyingProductIds() === [],
            ] : null,
            'referrals' => $referralsActive ? [
                'referrals_required' => max(1, (int) $settings->referrals_required),
                'referrer_reward_title' => $settings->referrer_reward_title,
                'referred_reward_title' => $this->referredRewardTitle($settings),
                'referral_validity_days' => $settings->referral_validity_days,
                'reward_validity_days' => $settings->referral_reward_validity_days,
            ] : null,
        ];
    }

    /** Estado de fidelización de un cliente para su cuenta en la tienda virtual. */
    public function customerAccount(Customer $customer, Company $company): array
    {
        $program = $this->publicProgram($company);
        $stars = LoyaltyStar::withoutGlobalScopes()->where('company_id', $company->id)->where('customer_id', $customer->id)->available();
        $nextExpiry = (clone $stars)->whereNotNull('expires_at')->min('expires_at');
        $rewards = LoyaltyReward::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->where('customer_id', $customer->id)
            ->latest('id')
            ->limit(30)
            ->get();

        return [
            'program' => $program,
            'referral' => $program['referrals'] ? [
                'code' => $this->ensureReferralCode($customer),
                'progress' => $this->pendingReferralsTowardsReward($customer),
                'required' => $program['referrals']['referrals_required'],
            ] : null,
            'stars' => $program['stars'] ? $stars->count() : 0,
            'next_star_expiry' => $program['stars'] && $nextExpiry ? Carbon::parse($nextExpiry)->format('Y-m-d') : null,
            'rewards' => $rewards->map(fn (LoyaltyReward $reward) => [
                'title' => $reward->title,
                'code' => $reward->code,
                'source' => $reward->source,
                'status' => $reward->displayStatus(),
                'expires_at' => $reward->expires_at?->format('Y-m-d'),
                'redeemed_at' => $reward->redeemed_at?->format('Y-m-d'),
            ])->values()->all(),
            'referrals' => CustomerReferral::withoutGlobalScopes()
                ->where('company_id', $company->id)
                ->where('referrer_customer_id', $customer->id)
                ->with(['referred' => fn ($query) => $query->withoutGlobalScopes()->select('id', 'name')])
                ->latest('id')
                ->get()
                ->map(fn (CustomerReferral $referral) => [
                    'name' => Str::of((string) $referral->referred?->name)->explode(' ')->first() ?: 'Cliente',
                    'status' => $referral->displayStatus(),
                    // true: este amigo ya se usó para entregar un premio y no vuelve a contar.
                    'rewarded' => $referral->referrer_reward_id !== null,
                    'created_at' => $referral->created_at?->format('Y-m-d'),
                    'expires_at' => $referral->expires_at?->format('Y-m-d'),
                ])->values()->all(),
        ];
    }

    public function customerParticipates(?Customer $customer): bool
    {
        return $customer !== null && ! $customer->isFinalConsumer();
    }

    /**
     * Valida el premio que se canjea en una venta y, si da un servicio o
     * producto gratis, aplica el descuento de una unidad en esa línea.
     *
     * @return array{0: array, 1: LoyaltyReward}
     */
    public function prepareRedemption(int $rewardId, int $customerId, array $items): array
    {
        $reward = LoyaltyReward::query()->with('product')->lockForUpdate()->find($rewardId);

        if (! $reward || (int) $reward->customer_id !== $customerId) {
            throw ValidationException::withMessages(['loyalty_reward_id' => 'El premio no corresponde al cliente seleccionado.']);
        }
        if (! $reward->isUsable()) {
            throw ValidationException::withMessages(['loyalty_reward_id' => 'El premio ya fue usado, anulado o está vencido.']);
        }

        if ($reward->product_id) {
            $index = collect($items)->search(fn (array $item) => (int) ($item['product_id'] ?? 0) === (int) $reward->product_id);
            if ($index === false) {
                $name = $reward->product?->name ?? 'el producto del premio';
                throw ValidationException::withMessages(['loyalty_reward_id' => "Agrega {$name} al carrito para canjear el premio."]);
            }
            $items[$index]['discount_type'] = 'fixed';
            $items[$index]['discount_value'] = round((float) ($items[$index]['unit_price'] ?? 0), 2);
            $items[$index]['is_gift'] = true;
            $items[$index]['gift_units'] = 1;
        }

        return [$items, $reward];
    }

    /** Valor del descuento de un premio (bienvenida del amigo) sobre la base ya descontada de la factura. */
    public function rewardDiscountAmount(?LoyaltyReward $reward, float $base): float
    {
        if (! $reward || ! $reward->discount_type || (float) $reward->discount_value <= 0 || $base <= 0) {
            return 0.0;
        }

        $amount = $reward->discount_type === 'percent'
            ? $base * min(100, (float) $reward->discount_value) / 100
            : (float) $reward->discount_value;

        return round(min($amount, $base), 2);
    }

    /** Texto del regalo de bienvenida del amigo, a partir del descuento configurado. */
    public function referredRewardTitle(LoyaltySetting $settings): ?string
    {
        $value = (float) $settings->referred_discount_value;
        if ($settings->referred_discount_type && $value > 0) {
            return $settings->referred_discount_type === 'percent'
                ? rtrim(rtrim(number_format($value, 2, ',', '.'), '0'), ',').'% de descuento de bienvenida'
                : '$'.number_format($value, 0, ',', '.').' de descuento de bienvenida';
        }

        return filled($settings->referred_reward_title) ? $settings->referred_reward_title : null;
    }

    /** Código corto y único con el que el cliente invita amigos desde la tienda. */
    public function ensureReferralCode(Customer $customer): string
    {
        if ($customer->referral_code) {
            return $customer->referral_code;
        }

        do {
            $code = Str::upper(Str::random(8));
        } while (Customer::withoutGlobalScopes()->where('company_id', $customer->company_id)->where('referral_code', $code)->exists());

        $customer->forceFill(['referral_code' => $code])->save();

        return $code;
    }

    public function findByReferralCode(int $companyId, ?string $code): ?Customer
    {
        $code = Str::upper(trim((string) $code));
        if ($code === '') {
            return null;
        }

        return Customer::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('referral_code', $code)
            ->where('is_active', true)
            ->first();
    }

    /** Amigos que ya compraron y aún no se han cambiado por un premio. */
    public function pendingReferralsTowardsReward(Customer $customer): int
    {
        return CustomerReferral::withoutGlobalScopes()
            ->where('company_id', $customer->company_id)
            ->where('referrer_customer_id', $customer->id)
            ->where('status', CustomerReferral::STATUS_COMPLETED)
            ->whereNull('referrer_reward_id')
            ->count();
    }

    /** Registra estrellas, canjes y referidos después de crear la venta. */
    public function processSale(Sale $sale, int $userId, ?LoyaltyReward $redeemedReward = null): void
    {
        if ($redeemedReward) {
            $redeemedReward->update([
                'status' => LoyaltyReward::STATUS_REDEEMED,
                'redeemed_at' => now(),
                'redeemed_sale_id' => $sale->id,
                'redeemed_by' => $userId,
            ]);
        }

        $customer = $sale->customer_id ? Customer::query()->find($sale->customer_id) : null;
        if (! $this->customerParticipates($customer) || ! $sale->company_id) {
            return;
        }

        $settings = $this->settings((int) $sale->company_id);

        $company = Company::query()->find($sale->company_id);

        if ($settings->stars_enabled && $this->supportsStars($company)) {
            $this->awardStars($sale, $customer, $settings, $redeemedReward);
        }

        if ($settings->referrals_enabled && $this->supportsReferrals($company) && (float) $sale->total > 0) {
            $this->completeReferral($sale, $customer, $settings);
        }
    }

    public function qualifyingServicesQuery(LoyaltySetting $settings)
    {
        $ids = $settings->qualifyingProductIds();

        return Product::query()
            ->where('product_type', Product::TYPE_SERVICE)
            ->when($ids !== [], fn ($query) => $query->whereIn('id', $ids));
    }

    private function awardStars(Sale $sale, Customer $customer, LoyaltySetting $settings, ?LoyaltyReward $redeemedReward): void
    {
        $sale->loadMissing('items');
        $qualifying = $this->qualifyingServicesQuery($settings)
            ->whereIn('id', $sale->items->pluck('product_id'))
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $freeUnitProductId = $redeemedReward?->product_id ? (int) $redeemedReward->product_id : null;
        $expiresAt = $settings->stars_validity_days ? now()->addDays($settings->stars_validity_days) : null;
        $created = 0;

        foreach ($sale->items as $item) {
            if (! in_array((int) $item->product_id, $qualifying, true) || (float) $item->line_total <= 0) {
                continue;
            }
            $units = (int) floor((float) $item->quantity);
            if ($freeUnitProductId === (int) $item->product_id) {
                $units--;
                $freeUnitProductId = null;
            }
            for ($i = 0; $i < $units; $i++) {
                LoyaltyStar::query()->create([
                    'company_id' => $sale->company_id,
                    'customer_id' => $customer->id,
                    'sale_id' => $sale->id,
                    'product_id' => $item->product_id,
                    'earned_at' => now(),
                    'expires_at' => $expiresAt,
                ]);
                $created++;
            }
        }

        if ($created > 0) {
            $this->convertStarsToRewards($customer, $settings);
        }
    }

    /** Convierte cada bloque completo de estrellas vigentes en un premio. */
    public function convertStarsToRewards(Customer $customer, LoyaltySetting $settings): Collection
    {
        $issued = collect();
        $required = max(1, (int) $settings->stars_required);

        while (true) {
            $stars = LoyaltyStar::query()
                ->where('customer_id', $customer->id)
                ->available()
                ->orderByRaw('expires_at IS NULL')
                ->orderBy('expires_at')
                ->orderBy('id')
                ->lockForUpdate()
                ->limit($required)
                ->get();

            if ($stars->count() < $required) {
                return $issued;
            }

            $reward = $this->issueReward(
                customer: $customer,
                source: LoyaltyReward::SOURCE_STARS,
                title: $settings->star_reward_title,
                productId: $settings->star_reward_product_id,
                validityDays: $settings->star_reward_validity_days,
            );
            LoyaltyStar::query()->whereKey($stars->pluck('id'))->update(['loyalty_reward_id' => $reward->id]);
            $issued->push($reward);
        }
    }

    public function issueReward(Customer $customer, string $source, string $title, ?int $productId, ?int $validityDays, ?int $referralId = null, ?string $discountType = null, float $discountValue = 0): LoyaltyReward
    {
        return LoyaltyReward::withoutGlobalScopes()->create([
            'company_id' => $customer->company_id,
            'customer_id' => $customer->id,
            'source' => $source,
            'title' => $title,
            'product_id' => $productId,
            'discount_type' => $discountValue > 0 ? $discountType : null,
            'discount_value' => $discountValue > 0 ? $discountValue : 0,
            'code' => $this->uniqueCode((int) $customer->company_id),
            'status' => LoyaltyReward::STATUS_AVAILABLE,
            'expires_at' => $validityDays ? now()->addDays($validityDays)->endOfDay() : null,
            'customer_referral_id' => $referralId,
        ]);
    }

    private function uniqueCode(int $companyId): string
    {
        do {
            $code = 'FID-'.Str::upper(Str::random(6));
        } while (LoyaltyReward::withoutGlobalScopes()->where('company_id', $companyId)->where('code', $code)->exists());

        return $code;
    }

    public function registerReferral(Customer $referrer, Customer $referred, ?User $user = null): CustomerReferral
    {
        $settings = $this->settings((int) $referred->company_id);

        if (! $settings->referrals_enabled) {
            throw ValidationException::withMessages(['referrer_customer_id' => 'El programa de referidos está desactivado.']);
        }
        if ($referrer->is($referred)) {
            throw ValidationException::withMessages(['referrer_customer_id' => 'Un cliente no puede referirse a sí mismo.']);
        }
        if (! $this->customerParticipates($referrer) || ! $this->customerParticipates($referred)) {
            throw ValidationException::withMessages(['referrer_customer_id' => 'Consumidor Final no participa en el programa de referidos.']);
        }
        if (CustomerReferral::withoutGlobalScopes()->where('company_id', $referred->company_id)->where('referred_customer_id', $referred->id)->exists()) {
            throw ValidationException::withMessages(['referred_customer_id' => 'Este cliente ya fue registrado como referido.']);
        }
        if (Sale::withoutGlobalScopes()->where('company_id', $referred->company_id)->where('customer_id', $referred->id)->where('total', '>', 0)->exists()) {
            throw ValidationException::withMessages(['referred_customer_id' => 'Solo se pueden referir clientes nuevos, sin compras registradas.']);
        }

        return DB::transaction(function () use ($referrer, $referred, $settings, $user): CustomerReferral {
            $referral = CustomerReferral::withoutGlobalScopes()->create([
                'company_id' => $referred->company_id,
                'referrer_customer_id' => $referrer->id,
                'referred_customer_id' => $referred->id,
                'status' => CustomerReferral::STATUS_PENDING,
                'expires_at' => $settings->referral_validity_days ? now()->addDays($settings->referral_validity_days)->endOfDay() : null,
                'registered_by' => $user?->id,
            ]);

            $welcomeTitle = $this->referredRewardTitle($settings);
            if ($welcomeTitle) {
                $hasDiscount = $settings->referred_discount_type && (float) $settings->referred_discount_value > 0;
                $this->issueReward(
                    customer: $referred,
                    source: LoyaltyReward::SOURCE_REFERRED,
                    title: $welcomeTitle,
                    productId: $hasDiscount ? null : $settings->referred_reward_product_id,
                    validityDays: $settings->referral_reward_validity_days,
                    referralId: $referral->id,
                    discountType: $hasDiscount ? $settings->referred_discount_type : null,
                    discountValue: $hasDiscount ? (float) $settings->referred_discount_value : 0,
                );
            }

            return $referral;
        });
    }

    private function completeReferral(Sale $sale, Customer $customer, LoyaltySetting $settings): void
    {
        $referral = CustomerReferral::withoutGlobalScopes()
            ->where('company_id', $customer->company_id)
            ->where('referred_customer_id', $customer->id)
            ->where('status', CustomerReferral::STATUS_PENDING)
            ->lockForUpdate()
            ->first();

        if (! $referral || ($referral->expires_at && $referral->expires_at->isPast())) {
            return;
        }

        $referral->update([
            'status' => CustomerReferral::STATUS_COMPLETED,
            'completed_at' => now(),
            'completed_sale_id' => $sale->id,
        ]);

        $referrer = Customer::withoutGlobalScopes()->where('company_id', $customer->company_id)->find($referral->referrer_customer_id);
        if (! $referrer) {
            return;
        }

        // El premio llega cuando el cliente completa la meta de amigos que ya compraron.
        $required = max(1, (int) $settings->referrals_required);
        $completed = CustomerReferral::withoutGlobalScopes()
            ->where('company_id', $referrer->company_id)
            ->where('referrer_customer_id', $referrer->id)
            ->where('status', CustomerReferral::STATUS_COMPLETED)
            ->whereNull('referrer_reward_id')
            ->orderBy('completed_at')
            ->orderBy('id')
            ->lockForUpdate()
            ->limit($required)
            ->get();

        if ($completed->count() < $required) {
            return;
        }

        $reward = $this->issueReward(
            customer: $referrer,
            source: LoyaltyReward::SOURCE_REFERRER,
            title: $settings->referrer_reward_title,
            productId: $settings->referrer_reward_product_id,
            validityDays: $settings->referral_reward_validity_days,
            referralId: $referral->id,
        );
        CustomerReferral::withoutGlobalScopes()->whereKey($completed->pluck('id'))->update(['referrer_reward_id' => $reward->id]);
    }

    /** Retira las estrellas aún no canjeadas que generó un servicio devuelto. */
    public function revokeForReturn(Sale $sale, int $productId, float $quantity): int
    {
        $units = (int) floor($quantity);
        if ($units <= 0) {
            return 0;
        }

        $ids = LoyaltyStar::query()
            ->where('sale_id', $sale->id)
            ->where('product_id', $productId)
            ->whereNull('loyalty_reward_id')
            ->whereNull('revoked_at')
            ->orderByDesc('id')
            ->limit($units)
            ->pluck('id');

        return LoyaltyStar::query()->whereKey($ids)->update(['revoked_at' => now()]);
    }

    public function redeemManually(LoyaltyReward $reward, User $user): void
    {
        if (! $reward->isUsable()) {
            throw ValidationException::withMessages(['reward' => 'El premio ya fue usado, anulado o está vencido.']);
        }
        $reward->update([
            'status' => LoyaltyReward::STATUS_REDEEMED,
            'redeemed_at' => now(),
            'redeemed_by' => $user->id,
        ]);
    }

    /** Resumen para POS y fichas: estrellas vigentes y premios disponibles. */
    public function summary(Customer $customer): array
    {
        $settings = $this->settings((int) $customer->company_id);
        $stars = LoyaltyStar::query()->where('customer_id', $customer->id)->available();
        $nextExpiry = (clone $stars)->whereNotNull('expires_at')->min('expires_at');

        return [
            'participates' => $this->customerParticipates($customer),
            'stars_enabled' => $settings->stars_enabled && $this->supportsStars($customer->company),
            'stars' => $stars->count(),
            'stars_required' => (int) $settings->stars_required,
            'star_reward_title' => $settings->star_reward_title,
            'next_star_expiry' => $nextExpiry ? Carbon::parse($nextExpiry)->format('Y-m-d') : null,
            'rewards' => LoyaltyReward::query()
                ->where('customer_id', $customer->id)
                ->usable()
                ->with('product:id,name')
                ->orderByRaw('expires_at IS NULL')
                ->orderBy('expires_at')
                ->get()
                ->map(fn (LoyaltyReward $reward) => [
                    'id' => $reward->id,
                    'title' => $reward->title,
                    'code' => $reward->code,
                    'source' => $reward->source,
                    'product_id' => $reward->product_id,
                    'product_name' => $reward->product?->name,
                    'discount_type' => $reward->discount_type,
                    'discount_value' => (float) $reward->discount_value,
                    // El descuento de bienvenida del amigo se aplica solo en su factura.
                    'auto_apply' => $reward->source === LoyaltyReward::SOURCE_REFERRED && $reward->discount_type !== null,
                    'expires_at' => $reward->expires_at?->format('Y-m-d'),
                ])->values()->all(),
        ];
    }
}
