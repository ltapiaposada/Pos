<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;

class LoyaltySetting extends Model
{
    use BelongsToCompany;

    protected $fillable = [
        'company_id',
        'stars_enabled',
        'stars_required',
        'star_reward_title',
        'star_reward_product_id',
        'stars_validity_days',
        'star_reward_validity_days',
        'qualifying_product_ids',
        'referrals_enabled',
        'referrals_required',
        'referrer_reward_title',
        'referrer_reward_product_id',
        'referred_reward_title',
        'referred_reward_product_id',
        'referred_discount_type',
        'referred_discount_value',
        'referral_validity_days',
        'referral_reward_validity_days',
    ];

    protected $casts = [
        'stars_enabled' => 'boolean',
        'referrals_enabled' => 'boolean',
        'stars_required' => 'integer',
        'referrals_required' => 'integer',
        'referred_discount_value' => 'decimal:2',
        'stars_validity_days' => 'integer',
        'star_reward_validity_days' => 'integer',
        'referral_validity_days' => 'integer',
        'referral_reward_validity_days' => 'integer',
        'qualifying_product_ids' => 'array',
    ];

    public static function forCompany(int $companyId): self
    {
        $settings = static::withoutGlobalScopes()->firstOrCreate(['company_id' => $companyId]);

        // Recién creada, la fila aún no trae en memoria los valores por defecto de la base de datos.
        return $settings->wasRecentlyCreated ? $settings->refresh() : $settings;
    }

    /** IDs de servicios que otorgan estrella; vacío significa "todos los servicios". */
    public function qualifyingProductIds(): array
    {
        return collect($this->qualifying_product_ids ?? [])->map(fn ($id) => (int) $id)->filter()->values()->all();
    }

    public function starRewardProduct()
    {
        return $this->belongsTo(Product::class, 'star_reward_product_id');
    }

    public function referrerRewardProduct()
    {
        return $this->belongsTo(Product::class, 'referrer_reward_product_id');
    }

    public function referredRewardProduct()
    {
        return $this->belongsTo(Product::class, 'referred_reward_product_id');
    }
}
