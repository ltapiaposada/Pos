<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\AppointmentSchedule;
use App\Models\AppointmentUnavailableDate;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class AppointmentAvailabilityService
{
    public function ensureDefaults(int $companyId): void
    {
        foreach (AppointmentSchedule::dayLabels() as $day => $label) {
            $open = in_array($day, [1, 2, 3, 4, 5, 6], true);
            AppointmentSchedule::withoutGlobalScopes()->firstOrCreate(
                ['company_id' => $companyId, 'barber_user_id' => 0, 'day_of_week' => $day, 'period' => 1],
                [
                    'is_open' => $open,
                    'starts_at' => $open ? '09:00:00' : null,
                    'ends_at' => $open ? ($day === 6 ? '13:00:00' : '18:00:00') : null,
                    'slot_minutes' => 30,
                ],
            );
        }
    }

    public function barbers(int $companyId)
    {
        return User::query()->where('company_id', $companyId)
            ->whereHas('roles', fn ($roles) => $roles->where('name', 'barbero'));
    }

    public function lockBookingCalendar(int $companyId): void
    {
        AppointmentSchedule::withoutGlobalScopes()->where('company_id', $companyId)
            ->where('barber_user_id', 0)->where('day_of_week', 1)->where('period', 1)
            ->lockForUpdate()->firstOrFail();
    }

    public function scheduledBarbers(int $companyId): Collection
    {
        return $this->barbers($companyId)->whereIn('id', AppointmentSchedule::withoutGlobalScopes()
            ->where('company_id', $companyId)->where('barber_user_id', '>', 0)
            ->select('barber_user_id'))->orderBy('name')->get(['id', 'name']);
    }

    public function barberBookingDates(int $companyId, Collection $barbers): Collection
    {
        $days = AppointmentSchedule::withoutGlobalScopes()->where('company_id', $companyId)
            ->whereIn('barber_user_id', $barbers->pluck('id'))->where('is_open', true)
            ->whereNotNull('starts_at')->whereNotNull('ends_at')
            ->distinct()->pluck('day_of_week');
        $today = now()->startOfDay();
        $closed = AppointmentUnavailableDate::withoutGlobalScopes()->where('company_id', $companyId)
            ->whereBetween('unavailable_on', [$today->toDateString(), $today->copy()->addDays(30)->toDateString()])
            ->get()->map(fn (AppointmentUnavailableDate $date) => $date->unavailable_on->toDateString());

        return collect(range(0, 30))
            ->map(fn (int $offset) => $today->copy()->addDays($offset))
            ->filter(fn (Carbon $date) => $days->contains($date->dayOfWeek) && ! $closed->contains($date->toDateString()))
            ->map(fn (Carbon $date) => $date->toDateString())
            ->values();
    }

    private function schedules(int $companyId, ?int $barberId = null)
    {
        $query = AppointmentSchedule::withoutGlobalScopes()->where('company_id', $companyId);
        $owner = $barberId && (clone $query)->where('barber_user_id', $barberId)->exists() ? $barberId : 0;

        return $query->where('barber_user_id', $owner);
    }

    /** @return Collection<int, Carbon> */
    public function slots(int $companyId, Carbon|string $date, ?int $ignoreAppointmentId = null, ?int $barberId = null, int $serviceCount = 1): Collection
    {
        $this->ensureDefaults($companyId);

        return $this->availableSlots($companyId, $date, $ignoreAppointmentId, $barberId, $serviceCount);
    }

    public function nextBarberSlot(int $companyId, User $barber, int $customerId, ?string $guestKey, int $serviceCount = 1): ?Carbon
    {
        foreach ($this->barberBookingDates($companyId, collect([$barber])) as $date) {
            if ($this->customerHasActiveAppointmentOnDate($companyId, $customerId, $date, null, $guestKey)) {
                continue;
            }

            $slot = $this->availableSlots($companyId, $date, null, $barber->id, $serviceCount)->first();
            if ($slot) {
                return $slot;
            }
        }

        return null;
    }

    /** @return Collection<int, Carbon> */
    private function availableSlots(int $companyId, Carbon|string $date, ?int $ignoreAppointmentId, ?int $barberId, int $serviceCount): Collection
    {
        $date = $date instanceof Carbon ? $date->copy()->startOfDay() : Carbon::parse($date)->startOfDay();
        if (AppointmentUnavailableDate::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->whereDate('unavailable_on', $date->toDateString())
            ->exists()) {
            return collect();
        }
        $schedules = $this->schedules($companyId, $barberId)
            ->where('day_of_week', $date->dayOfWeek)
            ->where('is_open', true)
            ->orderBy('period')
            ->get();

        if ($schedules->isEmpty()) {
            return collect();
        }

        $appointmentsQuery = Appointment::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->whereDate('scheduled_at', $date->toDateString())
            ->when($barberId, fn ($query) => $query->where(fn ($staff) => $staff
                ->where('barber_user_id', $barberId)->orWhereNull('barber_user_id')))
            ->whereNotIn('status', [Appointment::STATUS_CANCELLED, Appointment::STATUS_NO_SHOW]);
        if ($ignoreAppointmentId) {
            $appointmentsQuery->whereKeyNot($ignoreAppointmentId);
        }
        $appointments = $appointmentsQuery->get();

        $slots = collect();
        foreach ($schedules as $schedule) {
            if (! $schedule->starts_at || ! $schedule->ends_at) {
                continue;
            }
            $start = Carbon::parse($date->toDateString().' '.$schedule->starts_at);
            $end = Carbon::parse($date->toDateString().' '.$schedule->ends_at);
            $minutes = max(5, (int) $schedule->slot_minutes);
            $duration = $minutes * $serviceCount;
            for ($slot = $start->copy(); $slot->copy()->addMinutes($duration)->lte($end); $slot->addMinutes($minutes)) {
                $slotEnd = $slot->copy()->addMinutes($duration);
                $overlaps = $appointments->contains(function (Appointment $appointment) use ($slot, $slotEnd): bool {
                    $appointmentStart = $appointment->scheduled_at;
                    $appointmentEnd = $appointmentStart->copy()->addMinutes($appointment->duration_minutes);

                    return $slot->lt($appointmentEnd) && $slotEnd->gt($appointmentStart);
                });

                if ($slot->isFuture() && ! $overlaps) {
                    $slots->push($slot->copy());
                }
            }
        }

        return $slots->sort()->unique(fn (Carbon $time) => $time->timestamp)->values();
    }

    public function isAvailable(int $companyId, Carbon|string $scheduledAt, ?int $ignoreAppointmentId = null, ?int $barberId = null, int $serviceCount = 1): bool
    {
        $scheduledAt = $scheduledAt instanceof Carbon ? $scheduledAt : Carbon::parse($scheduledAt);

        return $this->slots($companyId, $scheduledAt->toDateString(), $ignoreAppointmentId, $barberId, $serviceCount)
            ->contains(fn (Carbon $slot) => $slot->equalTo($scheduledAt));
    }

    public function customerHasActiveAppointmentOnDate(
        int $companyId,
        int $customerId,
        Carbon|string $date,
        ?int $ignoreAppointmentId = null,
        ?string $guestKey = null,
    ): bool {
        $date = $date instanceof Carbon ? $date : Carbon::parse($date);
        $query = Appointment::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('customer_id', $customerId)
            ->when($guestKey, fn ($query) => $query->where('guest_key', $guestKey))
            ->whereDate('scheduled_at', $date->toDateString())
            ->whereNotIn('status', [
                Appointment::STATUS_COMPLETED,
                Appointment::STATUS_CANCELLED,
                Appointment::STATUS_NO_SHOW,
            ]);

        if ($ignoreAppointmentId) {
            $query->whereKeyNot($ignoreAppointmentId);
        }

        return $query->exists();
    }

    public function isOpenOnDate(int $companyId, Carbon|string $date, ?int $barberId = null): bool
    {
        $date = $date instanceof Carbon ? $date->copy()->startOfDay() : Carbon::parse($date)->startOfDay();
        $this->ensureDefaults($companyId);

        if (AppointmentUnavailableDate::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->whereDate('unavailable_on', $date->toDateString())
            ->exists()) {
            return false;
        }

        return $this->schedules($companyId, $barberId)
            ->where('day_of_week', $date->dayOfWeek)
            ->where('is_open', true)
            ->whereNotNull('starts_at')
            ->whereNotNull('ends_at')
            ->exists();
    }

    /** @return array<int, string> */
    public function operatingHours(int $companyId, Carbon|string $date, ?int $barberId = null): array
    {
        $date = $date instanceof Carbon ? $date->copy()->startOfDay() : Carbon::parse($date)->startOfDay();
        $this->ensureDefaults($companyId);

        return $this->schedules($companyId, $barberId)
            ->where('day_of_week', $date->dayOfWeek)
            ->where('is_open', true)
            ->whereNotNull('starts_at')
            ->whereNotNull('ends_at')
            ->orderBy('period')
            ->get()
            ->map(fn (AppointmentSchedule $schedule) => substr((string) $schedule->starts_at, 0, 5).'–'.substr((string) $schedule->ends_at, 0, 5))
            ->values()
            ->all();
    }

    public function slotMinutes(int $companyId, Carbon|string $scheduledAt, ?int $barberId = null): int
    {
        $scheduledAt = $scheduledAt instanceof Carbon ? $scheduledAt : Carbon::parse($scheduledAt);
        $this->ensureDefaults($companyId);

        return (int) ($this->schedules($companyId, $barberId)
            ->where('day_of_week', $scheduledAt->dayOfWeek)
            ->where('is_open', true)
            ->whereTime('starts_at', '<=', $scheduledAt->format('H:i:s'))
            ->whereTime('ends_at', '>', $scheduledAt->format('H:i:s'))
            ->orderBy('period')
            ->value('slot_minutes') ?? 30);
    }
}
