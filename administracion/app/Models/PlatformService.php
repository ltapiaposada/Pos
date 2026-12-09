<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class PlatformService extends Model
{
    protected $table = 'platform_services';

    protected $fillable = ['slug', 'name', 'is_active', 'pos_profile'];

    public const BASE_SERVICES = ['pos', 'optic', 'ecommerce'];

    public const POS_PROFILES = ['pos' => 'Barbería / POS', 'optic' => 'Óptica'];

    public function scopeForPos(Builder $query): Builder
    {
        return $query->where(fn (Builder $services) => $services
            ->whereIn('slug', array_keys(self::POS_PROFILES))
            ->orWhereIn('pos_profile', array_keys(self::POS_PROFILES)));
    }

    public function supportsPos(): bool
    {
        return isset(self::POS_PROFILES[$this->pos_profile ?? $this->slug]);
    }

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function plans()
    {
        return $this->hasMany(Plan::class);
    }

    public function subscriptions()
    {
        return $this->hasMany(Subscription::class, 'platform_service_id');
    }
}
