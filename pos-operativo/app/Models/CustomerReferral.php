<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;

class CustomerReferral extends Model
{
    use BelongsToCompany;

    public const STATUS_PENDING = 'pending';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'company_id',
        'referrer_customer_id',
        'referred_customer_id',
        'status',
        'expires_at',
        'completed_at',
        'completed_sale_id',
        'referrer_reward_id',
        'registered_by',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function displayStatus(): string
    {
        if ($this->status === self::STATUS_PENDING && $this->expires_at?->isPast()) {
            return 'expired';
        }

        return $this->status;
    }

    public static function statusLabels(): array
    {
        return [
            self::STATUS_PENDING => 'Pendiente de primera visita',
            self::STATUS_COMPLETED => 'Completado',
            self::STATUS_CANCELLED => 'Anulado',
            'expired' => 'Vencido',
        ];
    }

    public function referrer()
    {
        return $this->belongsTo(Customer::class, 'referrer_customer_id');
    }

    public function referred()
    {
        return $this->belongsTo(Customer::class, 'referred_customer_id');
    }

    public function completedSale()
    {
        return $this->belongsTo(Sale::class, 'completed_sale_id');
    }

    public function rewards()
    {
        return $this->hasMany(LoyaltyReward::class);
    }
}
