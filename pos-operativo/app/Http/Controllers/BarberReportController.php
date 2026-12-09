<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\User;
use App\Support\CompanyRules;
use Illuminate\Http\Request;

class BarberReportController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'barber_id' => ['nullable', 'integer'],
        ]);
        $companyId = CompanyRules::currentCompanyId();
        $from = $data['from'] ?? now()->startOfMonth()->toDateString();
        $to = $data['to'] ?? now()->toDateString();
        $canViewAll = $request->user()->can('view_reports');
        $barbers = User::query()
            ->when($companyId, fn ($query) => $query->where('company_id', $companyId))
            ->whereHas('roles', fn ($query) => $query->where('name', 'barbero'))
            ->orderBy('name')
            ->get(['id', 'name']);
        $barberId = $canViewAll ? ($data['barber_id'] ?? null) : $request->user()->id;

        $appointments = Appointment::query()
            ->with(['barber:id,name', 'sale:id,total,currency'])
            ->where('status', Appointment::STATUS_COMPLETED)
            ->whereNotNull('barber_user_id')
            ->whereDate('scheduled_at', '>=', $from)
            ->whereDate('scheduled_at', '<=', $to)
            ->when($barberId, fn ($query) => $query->where('barber_user_id', $barberId))
            ->orderBy('scheduled_at')
            ->get();

        $rows = $appointments
            ->groupBy('barber_user_id')
            ->map(function ($items) {
                $first = $items->first();

                return (object) [
                    'barber' => $first->barber,
                    'cuts' => $items->count(),
                    'billed_total' => $items->sum(fn (Appointment $appointment) => (float) ($appointment->sale?->total ?? 0)),
                    'unbilled' => $items->whereNull('sale_id')->count(),
                    'currency' => $items->first(fn (Appointment $appointment) => $appointment->sale?->currency)?->sale?->currency ?? 'COP',
                ];
            })
            ->sortByDesc('cuts')
            ->values();

        return view('reports.barbers', compact('barbers', 'from', 'to', 'barberId', 'canViewAll', 'rows'));
    }
}
