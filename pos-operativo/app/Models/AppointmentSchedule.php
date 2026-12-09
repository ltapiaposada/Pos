<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;

class AppointmentSchedule extends Model
{
    use BelongsToCompany;

    protected $fillable = ['company_id', 'barber_user_id', 'day_of_week', 'period', 'is_open', 'starts_at', 'ends_at', 'slot_minutes'];

    protected $casts = ['is_open' => 'boolean'];

    public static function dayLabels(): array
    {
        return [
            1 => 'Lunes', 2 => 'Martes', 3 => 'Miércoles', 4 => 'Jueves',
            5 => 'Viernes', 6 => 'Sábado', 0 => 'Domingo',
        ];
    }
}
