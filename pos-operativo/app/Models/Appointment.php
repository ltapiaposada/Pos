<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Collection;

class Appointment extends Model
{
    use BelongsToCompany;
    use HasFactory;

    public const STATUS_PENDING = 'pending';
    public const STATUS_CONFIRMED = 'confirmed';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_NO_SHOW = 'no_show';

    protected $fillable = [
        'company_id', 'branch_id', 'customer_id', 'product_id', 'sale_id', 'created_by_user_id', 'barber_user_id',
        'scheduled_at', 'duration_minutes', 'status', 'source', 'notes', 'guest_key', 'guest_name',
    ];

    protected $casts = ['scheduled_at' => 'datetime'];

    public static function statusOptions(): array
    {
        return [
            self::STATUS_PENDING => 'Pendiente de confirmar',
            self::STATUS_CONFIRMED => 'Confirmada',
            self::STATUS_COMPLETED => 'Atendida',
            self::STATUS_CANCELLED => 'Cancelada',
            self::STATUS_NO_SHOW => 'No asistió',
        ];
    }

    public function branch() { return $this->belongsTo(Branch::class); }
    public function customer() { return $this->belongsTo(Customer::class)->withTrashed(); }
    public function product() { return $this->belongsTo(Product::class)->withTrashed(); }
    public function sale() { return $this->belongsTo(Sale::class); }
    public function createdBy() { return $this->belongsTo(User::class, 'created_by_user_id'); }
    public function barber() { return $this->belongsTo(User::class, 'barber_user_id'); }

    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'appointment_services')->withTrashed()->orderBy('name');
    }

    /** @return Collection<int, Product> */
    public function billableServices(): Collection
    {
        return $this->services->isNotEmpty() ? $this->services : collect([$this->product])->filter();
    }

    /** Nombre visible de quien reservó: el invitado del QR se identifica por el nombre que escribió. */
    public function customerDisplayName(): string
    {
        return filled($this->guest_name)
            ? $this->guest_name.' (sin registro)'
            : (string) $this->customer?->name;
    }

    public function serviceNames(): string
    {
        return $this->billableServices()->pluck('name')->implode(', ');
    }

    public function scopeManageableBy(Builder $query, User $user): Builder
    {
        return $query->when($user->personalAppointmentBarberId(), fn (Builder $query, int $barberId) =>
            $query->where('barber_user_id', $barberId));
    }

    public function authorizeManagementBy(User $user): void
    {
        $barberId = $user->personalAppointmentBarberId();
        abort_if($barberId && $barberId !== (int) $this->barber_user_id, 403);
    }

    public function canBeInvoiced(): bool
    {
        return ! in_array($this->status, [self::STATUS_CANCELLED, self::STATUS_NO_SHOW], true)
            && $this->billableServices()->isNotEmpty()
            && $this->billableServices()->every(fn (Product $service) => ! $service->trashed())
            && $this->customer && ! $this->customer->trashed();
    }
}
