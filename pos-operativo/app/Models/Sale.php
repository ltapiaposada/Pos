<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompanyThroughBranch;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Sale extends Model
{
    use BelongsToCompanyThroughBranch;
    use HasFactory;

    public const STATUS_PAID = 'paid';

    public const STATUS_PENDING = 'pending';

    public const STATUS_PROCESSING = 'processing';

    public const STATUS_SHIPPED = 'shipped';

    public const STATUS_DELIVERED = 'delivered';

    public const STATUS_CANCELLED = 'cancelled';

    public const SOURCE_POS = 'pos';

    public const SOURCE_ECOMMERCE = 'ecommerce';

    public const SOURCE_RESTAURANT = 'restaurant';

    protected $fillable = [
        'company_id',
        'external_order_uuid',
        'branch_id',
        'user_id',
        'customer_id',
        'medical_order_id',
        'cash_register_session_id',
        'sale_number',
        'status',
        'order_source',
        'subtotal',
        'discount_total',
        'tax_total',
        'shipping_total',
        'coupon_discount_total',
        'coupon_code',
        'delivery_address',
        'customer_note',
        'total',
        'paid_total',
        'return_credit_total',
        'change_total',
        'currency',
        'sold_at',
        'invoiced_at',
        'invoiced_by_user_id',
        'accounted_at',
        'accounted_by_user_id',
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'discount_total' => 'decimal:2',
        'tax_total' => 'decimal:2',
        'shipping_total' => 'decimal:2',
        'coupon_discount_total' => 'decimal:2',
        'total' => 'decimal:2',
        'paid_total' => 'decimal:2',
        'return_credit_total' => 'decimal:2',
        'change_total' => 'decimal:2',
        'sold_at' => 'datetime',
        'invoiced_at' => 'datetime',
        'accounted_at' => 'datetime',
    ];

    public function scopeRecordedInvoices(Builder $query): Builder
    {
        return $query->where(function (Builder $invoice): void {
            $invoice->whereIn('order_source', [self::SOURCE_POS, self::SOURCE_RESTAURANT])
                ->orWhereNotNull('invoiced_at');
        });
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function items()
    {
        return $this->hasMany(SaleItem::class);
    }

    public function medicalOrder()
    {
        return $this->belongsTo(MedicalOrder::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function cashOnDeliveryPayment()
    {
        return $this->hasOne(Payment::class)->where('method', Payment::METHOD_CASH_ON_DELIVERY);
    }

    public function receivablePayments()
    {
        return $this->hasMany(Payment::class)
            ->whereNotIn('method', [Payment::METHOD_CREDIT, Payment::METHOD_CASH_ON_DELIVERY]);
    }

    public function scopeCollectible(Builder $query): Builder
    {
        return $query->where(function (Builder $sales): void {
            $sales->where('order_source', self::SOURCE_POS)
                ->orWhere(fn (Builder $orders) => $orders->cashOnDeliveryInvoices());
        });
    }

    public function scopeCashOnDeliveryInvoices(Builder $query): Builder
    {
        return $query->where('order_source', self::SOURCE_ECOMMERCE)
            ->whereNotNull('invoiced_at')
            ->whereNotNull('accounted_at')
            ->whereHas('cashOnDeliveryPayment');
    }

    public function scopeWithOutstandingReceivable(Builder $query): Builder
    {
        $collections = Payment::query()
            ->selectRaw('COALESCE(SUM(amount), 0)')
            ->whereColumn('payments.sale_id', 'sales.id')
            ->whereNotIn('method', [Payment::METHOD_CREDIT, Payment::METHOD_CASH_ON_DELIVERY])
            ->whereNull('voided_at')->toBase();

        return $query->where(function (Builder $sales) use ($collections): void {
            $sales->where(fn (Builder $pos) => $pos->where('order_source', self::SOURCE_POS)
                ->whereRaw('total > paid_total + return_credit_total'))
                ->orWhere(fn (Builder $orders) => $orders->cashOnDeliveryInvoices()
                    ->whereRaw('total - return_credit_total > ('.$collections->toSql().')', $collections->getBindings()));
        });
    }

    public function receivablePaidTotal(): float
    {
        if ($this->isEcommerceCashOnDelivery()) {
            // Older orders could be marked paid upon delivery without a collection.
            return round((float) $this->receivablePayments->whereNull('voided_at')->sum('amount'), 2);
        }

        return (float) $this->paid_total;
    }

    public function isEcommerceCashOnDelivery(): bool
    {
        return $this->order_source === self::SOURCE_ECOMMERCE && $this->cashOnDeliveryPayment !== null;
    }

    public function outstandingAmount(): float
    {
        return round(max(0, (float) $this->total - $this->receivablePaidTotal() - (float) $this->return_credit_total), 2);
    }

    public function returns()
    {
        return $this->hasMany(ReturnModel::class);
    }

    public function restaurantOrder()
    {
        return $this->hasOne(RestaurantOrder::class);
    }

    public function appointments()
    {
        return $this->hasMany(Appointment::class);
    }

    public function invoicedBy()
    {
        return $this->belongsTo(User::class, 'invoiced_by_user_id');
    }

    public function accountedBy()
    {
        return $this->belongsTo(User::class, 'accounted_by_user_id');
    }
}
