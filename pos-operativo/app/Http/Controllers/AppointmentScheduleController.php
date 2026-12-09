<?php

namespace App\Http\Controllers;

use App\Models\AppointmentSchedule;
use App\Models\AppointmentUnavailableDate;
use App\Models\Product;
use App\Services\AppointmentAvailabilityService;
use App\Support\CompanyRules;
use App\Support\CompanyContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AppointmentScheduleController extends Controller
{
    public function edit(Request $request, AppointmentAvailabilityService $availability): View
    {
        $companyId = CompanyRules::currentCompanyId();
        abort_unless($companyId, 422, 'No se pudo identificar la compañía.');
        $availability->ensureDefaults($companyId);
        $barberId = $this->barberId($request, $companyId, $availability);

        return view('appointments.schedule', [
            'days' => AppointmentSchedule::dayLabels(),
            'barberId' => $barberId,
            'hasBookableService' => Product::query()->where('product_type', Product::TYPE_SERVICE)
                ->where('is_active', true)->where('is_visible_ecommerce', true)->exists(),
            'barbers' => CompanyContext::isPosService() ? $availability->barbers($companyId)->orderBy('name')->get(['id', 'name']) : collect(),
            'schedules' => AppointmentSchedule::query()->where('barber_user_id', $barberId)->orderByRaw('CASE day_of_week WHEN 0 THEN 7 ELSE day_of_week END')->orderBy('period')->get()->groupBy('day_of_week'),
        ]);
    }

    public function update(Request $request, AppointmentAvailabilityService $availability): RedirectResponse
    {
        $companyId = CompanyRules::currentCompanyId();
        abort_unless($companyId, 422, 'No se pudo identificar la compañía.');
        $barberId = $this->barberId($request, $companyId, $availability);
        $availability->ensureDefaults($companyId);
        $data = $request->validate([
            'schedule' => ['required', 'array'],
            'schedule.*' => ['array'],
            'schedule.*.*.is_open' => ['nullable', 'boolean'],
            'schedule.*.*.starts_at' => ['nullable', 'date_format:H:i'],
            'schedule.*.*.ends_at' => ['nullable', 'date_format:H:i'],
            'schedule.*.*.slot_minutes' => ['required', 'integer', 'min:5', 'max:240'],
        ]);

        $rows = [];
        foreach (AppointmentSchedule::dayLabels() as $day => $label) {
            $openPeriods = [];
            foreach ([1, 2] as $period) {
                $row = $data['schedule'][$day][$period] ?? [];
                $open = (bool) ($row['is_open'] ?? false);
                $start = $row['starts_at'] ?? null;
                $end = $row['ends_at'] ?? null;
                if ($open && (! $start || ! $end || $start >= $end)) {
                    throw ValidationException::withMessages(["schedule.{$day}.{$period}.ends_at" => "{$label}: indica una hora final posterior a la inicial."]);
                }
                if ($open) {
                    foreach ($openPeriods as [$otherStart, $otherEnd]) {
                        if ($start < $otherEnd && $end > $otherStart) {
                            throw ValidationException::withMessages(["schedule.{$day}.{$period}.starts_at" => "{$label}: los turnos se superponen."]);
                        }
                    }
                    $openPeriods[] = [$start, $end];
                }
                $rows[] = [
                    'company_id' => $companyId,
                    'barber_user_id' => $barberId,
                    'day_of_week' => $day,
                    'period' => $period,
                    'is_open' => $open,
                    'starts_at' => $open ? $start : null,
                    'ends_at' => $open ? $end : null,
                    'slot_minutes' => $row['slot_minutes'] ?? 30,
                ];
            }
        }
        DB::transaction(function () use ($availability, $companyId, $rows): void {
            $availability->lockBookingCalendar($companyId);
            AppointmentSchedule::withoutGlobalScopes()->upsert(
                $rows, ['company_id', 'barber_user_id', 'day_of_week', 'period'],
                ['is_open', 'starts_at', 'ends_at', 'slot_minutes'],
            );
        });

        return redirect()->route('appointments.schedule.edit', $barberId ? ['barber_user_id' => $barberId] : [])
            ->with('status', 'Horarios disponibles actualizados.');
    }

    private function barberId(Request $request, int $companyId, AppointmentAvailabilityService $availability): int
    {
        $request->validate(['barber_user_id' => ['nullable', 'integer', 'min:0']]);
        $id = $request->integer('barber_user_id');
        abort_if($id && (! CompanyContext::isPosService() || ! $availability->barbers($companyId)->whereKey($id)->exists()), 404);

        return $id;
    }

    public function unavailableDates(): JsonResponse
    {
        $companyId = CompanyRules::currentCompanyId();
        abort_unless($companyId, 422, 'No se pudo identificar la compañía.');

        return response()->json(['dates' => AppointmentUnavailableDate::query()
            ->whereDate('unavailable_on', '>=', today())
            ->orderBy('unavailable_on')
            ->get()
            ->map(fn (AppointmentUnavailableDate $date) => $date->unavailable_on->toDateString())
            ->values()]);
    }

    public function updateUnavailableDates(Request $request): JsonResponse
    {
        $companyId = CompanyRules::currentCompanyId();
        abort_unless($companyId, 422, 'No se pudo identificar la compañía.');
        $data = $request->validate([
            'dates' => ['present', 'array', 'max:365'],
            'dates.*' => ['date', 'after_or_equal:today'],
        ]);
        $dates = collect($data['dates'])->unique()->values()->all();

        AppointmentUnavailableDate::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->whereDate('unavailable_on', '>=', today())
            ->delete();
        foreach ($dates as $date) {
            AppointmentUnavailableDate::withoutGlobalScopes()->create([
                'company_id' => $companyId,
                'unavailable_on' => $date,
            ]);
        }

        return response()->json(['message' => 'Fechas sin atención actualizadas.', 'dates' => $dates]);
    }
}
