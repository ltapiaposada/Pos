<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class LoyaltyReward extends Model
{
    use BelongsToCompany;

    public const SOURCE_STARS = 'stars';

    public const SOURCE_REFERRER = 'referrer';

    public const SOURCE_REFERRED = 'referred';

    public const STATUS_AVAILABLE = 'available';

    public const STATUS_REDEEMED = 'redeemed';

    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'company_id',
        'customer_id',
        'source',
        'title',
        'product_id',
        'discount_type',
        'discount_value',
        'code',
        'status',
        'expires_at',
        'redeemed_at',
        'redeemed_sale_id',
        'redeemed_by',
        'customer_referral_id',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'redeemed_at' => 'datetime',
        'discount_value' => 'decimal:2',
    ];

    public function scopeUsable(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_AVAILABLE)
            ->where(fn (Builder $q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }

    public function isUsable(): bool
    {
        return $this->status === self::STATUS_AVAILABLE
            && ($this->expires_at === null || $this->expires_at->isFuture());
    }

    /** Estado para mostrar, teniendo en cuenta el vencimiento. */
    public function displayStatus(): string
    {
        if ($this->status === self::STATUS_AVAILABLE && $this->expires_at?->isPast()) {
            return 'expired';
        }

        return $this->status;
    }

    public static function statusLabels(): array
    {
        return [
            self::STATUS_AVAILABLE => 'Disponible',
            self::STATUS_REDEEMED => 'Canjeado',
            self::STATUS_CANCELLED => 'Anulado',
            'expired' => 'Vencido',
        ];
    }

    public static function sourceLabels(): array
    {
        return [
            self::SOURCE_STARS => 'Estrellas',
            self::SOURCE_REFERRER => 'Por referir',
            self::SOURCE_REFERRED => 'Bienvenida referido',
        ];
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function redeemedSale()
    {
        return $this->belongsTo(Sale::class, 'redeemed_sale_id');
    }

    public function stars()
    {
        return $this->hasMany(LoyaltyStar::class);
    }
}
