<?php

namespace App\Services;

use App\Models\AdministrativeSubscription;
use App\Models\AdministrativeTenant;

class AppointmentTerminology
{
    public function label(AdministrativeTenant $company): string
    {
        return $this->isOptic($company) ? 'Agendar cita' : 'Apartar cupo';
    }

    public function isOptic(AdministrativeTenant $company): bool
    {
        return AdministrativeSubscription::query()
            ->where('company_id', $company->id)
            ->where('status', 'active')
            ->where('payment_status', 'paid')
            ->whereHas('service', fn ($query) => $query->where('slug', 'optic')->orWhere('pos_profile', 'optic'))
            ->exists();
    }
}
