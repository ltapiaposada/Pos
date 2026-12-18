<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Schema;

class Customer extends Model
{
    use BelongsToCompany;
    use HasFactory, SoftDeletes;

    public const TYPE_PERSON = 'person';

    public const TYPE_COMPANY = 'company';

    public const TYPE_SUPPLIER = 'supplier';

    /** Identificación genérica usada para ventas a consumidor final. */
    public const FINAL_CONSUMER_DOCUMENT = '222222222222';

    public const FINAL_CONSUMER_NAME = 'Consumidor Final';

    /**
     * Garantiza que la compañía tenga su cliente "Consumidor Final" activo,
     * restaurándolo si fue eliminado.
     */
    public static function ensureFinalConsumer(int $companyId): self
    {
        $customer = static::withoutGlobalScopes()->withTrashed()->firstOrNew([
            'company_id' => $companyId,
            'document' => self::FINAL_CONSUMER_DOCUMENT,
        ]);

        if (! $customer->exists) {
            $customer->fill([
                'name' => self::FINAL_CONSUMER_NAME,
                'contact_type' => self::TYPE_PERSON,
            ]);
        }

        $customer->is_active = true;
        $customer->deleted_at = null;
        $customer->save();

        return $customer;
    }

    public function loyaltyStars()
    {
        return $this->hasMany(LoyaltyStar::class);
    }

    public function loyaltyRewards()
    {
        return $this->hasMany(LoyaltyReward::class);
    }

    public function isFinalConsumer(): bool
    {
        return $this->document === self::FINAL_CONSUMER_DOCUMENT;
    }

    /** Excluye al Consumidor Final sin perder a los clientes sin documento (NULL), como los registrados en la tienda. */
    public function scopeExceptFinalConsumer(Builder $query): Builder
    {
        return $query->where(fn (Builder $q) => $q->whereNull('document')->orWhere('document', '!=', self::FINAL_CONSUMER_DOCUMENT));
    }

    protected $fillable = [
        'company_id',
        'external_customer_uuid',
        'referral_code',
        'user_id',
        'name',
        'document',
        'email',
        'phone',
        'address',
        'password',
        'contact_type',
        'is_active',
    ];

    protected $hidden = ['password'];

    protected $casts = [
        'is_active' => 'boolean',
        'password' => 'hashed',
    ];

    public static function supportsContactType(): bool
    {
        static $hasContactType = null;

        if ($hasContactType === null) {
            $hasContactType = Schema::hasColumn('customers', 'contact_type');
        }

        return $hasContactType;
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function sales()
    {
        return $this->hasMany(Sale::class);
    }
}
