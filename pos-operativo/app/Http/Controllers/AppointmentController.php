<?php

namespace App\Http\Controllers;

use App\Http\Requests\AppointmentRequest;
use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Product;
use App\Models\User;
use App\Services\AppointmentAvailabilityService;
use App\Services\SaleService;
use App\Support\CompanyRules;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AppointmentController extends Controller
{
    public function index(Request $request)
    {
        $query = Appointment::query()->manageableBy($request->user())
            ->with(['customer', 'product', 'services', 'branch', 'sale', 'barber'])->orderBy('scheduled_at');

        if ($date = $request->date('date')) {
            $query->whereDate('scheduled_at', $date);
        }
        if ($status = $request->string('status')->toString()) {
            $query->where('status', $status);
        }

        return view('appointments.index', [
            'appointments' => $query->paginate(25)->withQueryString(),
            'statusOptions' => Appointment::statusOptions(),
        ]);
    }

    public function create(Request $request)
    {
        return view('appointments.create', $this->formData($request->user()));
    }

    public function store(AppointmentRequest $request, AppointmentAvailabilityService $availability)
    {
        $companyId = CompanyRules::currentCompanyId();
        $data = $this->bookingData($request);
        $availability->ensureDefaults($companyId);
        $appointment = DB::transaction(function () use ($data, $companyId, $availability, $request): Appointment {
            $availability->lockBookingCalendar($companyId);

            return Appointment::query()->create([
                ...$this->checkedBooking($data, $companyId, $availability),
                'created_by_user_id' => $request->user()->id,
                'source' => 'pos',
            ]);
        }, 3);

        return redirect()->route('appointments.index')->with('status', "Cita #{$appointment->id} creada.");
    }

    public function edit(Request $request, Appointment $appointment)
    {
        $appointment->authorizeManagementBy($request->user());

        return view('appointments.edit', $this->formData($request->user(), ['appointment' => $appointment]));
    }

    public function update(AppointmentRequest $request, Appointment $appointment, AppointmentAvailabilityService $availability)
    {
        $appointment->authorizeManagementBy($request->user());
        $companyId = CompanyRules::currentCompanyId();
        $data = $this->bookingData($request);
        $availability->ensureDefaults($companyId);
        DB::transaction(function () use ($appointment, $data, $companyId, $availability, $request): void {
            $availability->lockBookingCalendar($companyId);
            $current = Appointment::query()->lockForUpdate()->findOrFail($appointment->id);
            $current->authorizeManagementBy($request->user());
            $current->update($this->checkedBooking($data, $companyId, $availability, $current));
        }, 3);

        return redirect()->route('appointments.index')->with('status', "Cita #{$appointment->id} actualizada.");
    }

    private function bookingData(AppointmentRequest $request): array
    {
        $data = $request->validated();
        if ($barberId = $request->user()->personalAppointmentBarberId()) {
            abort_if(isset($data['barber_user_id']) && (int) $data['barber_user_id'] !== $barberId, 403);
            $data['barber_user_id'] = $barberId;
        }

        return $data;
    }

    private function checkedBooking(array $data, int $companyId, AppointmentAvailabilityService $availability, ?Appointment $appointment = null): array
    {
        $serviceCount = max(1, $appointment?->billableServices()->count() ?? 1);
        if ($serviceCount > 1) {
            $data['product_id'] = $appointment->product_id;
        }
        $barberId = isset($data['barber_user_id']) ? (int) $data['barber_user_id'] : null;
        $scheduledAt = \Carbon\Carbon::parse($data['scheduled_at']);
        $sameTimeAndBarber = $appointment && $appointment->scheduled_at->equalTo($scheduledAt)
            && (int) $appointment->barber_user_id === (int) $barberId;
        $inactiveStatuses = [Appointment::STATUS_CANCELLED, Appointment::STATUS_NO_SHOW];
        $isInactive = in_array($data['status'], $inactiveStatuses, true);
        $restoring = $appointment && in_array($appointment->status, $inactiveStatuses, true);
        $customerId = (int) $data['customer_id'];
        $guestKey = (int) $appointment?->customer_id === $customerId ? $appointment?->guest_key : null;
        $finalConsumer = Customer::query()->whereKey($customerId)->where('document', '222222222222')->exists();

        if (! $isInactive && (! $finalConsumer || $guestKey) && $availability->customerHasActiveAppointmentOnDate(
            $companyId, $customerId, $scheduledAt, $appointment?->id, $guestKey
        )) {
            throw ValidationException::withMessages(['scheduled_at' => 'Este cliente ya tiene una cita asignada para ese día.']);
        }

        if (! $isInactive && (! $sameTimeAndBarber || $restoring)
            && ! $availability->isAvailable($companyId, $scheduledAt, $appointment?->id, $barberId, $serviceCount)) {
            throw ValidationException::withMessages(['scheduled_at' => 'Selecciona una fecha y hora disponible en el horario de atención.']);
        }

        $data['duration_minutes'] = $sameTimeAndBarber
            ? $appointment->duration_minutes
            : $availability->slotMinutes($companyId, $scheduledAt, $barberId) * $serviceCount;
        $data['guest_key'] = $guestKey;

        return $data;
    }

    public function cancel(Request $request, Appointment $appointment)
    {
        DB::transaction(function () use ($request, $appointment): void {
            $current = Appointment::query()->lockForUpdate()->findOrFail($appointment->id);
            $current->authorizeManagementBy($request->user());
            abort_unless(
                in_array($current->status, [Appointment::STATUS_PENDING, Appointment::STATUS_CONFIRMED], true),
                422,
                'Solo se pueden cancelar citas pendientes o confirmadas.'
            );
            $current->update(['status' => Appointment::STATUS_CANCELLED]);
        }, 3);

        return redirect()->route('appointments.index')->with('status', "Cita #{$appointment->id} cancelada.");
    }

    public function invoice(Request $request, Appointment $appointment, SaleService $sales)
    {
        $appointment->authorizeManagementBy($request->user());
        $data = $request->validate([
            'payment_method' => ['required', 'in:cash,card,transfer,other,credit'],
        ]);
        abort_unless(
            ! in_array($appointment->status, [Appointment::STATUS_CANCELLED, Appointment::STATUS_NO_SHOW], true),
            422,
            'No puedes facturar una cita cancelada o marcada como no asistió.'
        );
        if ($appointment->sale_id) {
            if ($request->expectsJson()) {
                return response()->json([
                    'sale_id' => $appointment->sale_id,
                    'ticket_url' => route('sales.ticket', $appointment->sale_id),
                ]);
            }

            return redirect()->route('sales.ticket', $appointment->sale_id);
        }

        $appointment->loadMissing(['product.tax', 'services.tax']);
        abort_unless($appointment->canBeInvoiced(), 422, 'El cliente o servicio de esta cita ya no está disponible.');
        $services = $appointment->billableServices();
        $total = round($services->sum(function (Product $service): float {
            $price = (float) $service->sale_price;

            return $price + round($price * (float) ($service->tax?->rate ?? 0) / 100, 2);
        }), 2);

        try {
            $sale = $sales->createSale([
                'appointment_id' => $appointment->id,
                'branch_id' => $appointment->branch_id,
                'customer_id' => $appointment->customer_id,
                'items' => $services->map(fn (Product $service) => [
                    'product_id' => $service->id,
                    'quantity' => 1,
                    'unit_price' => $service->sale_price,
                ])->values()->all(),
                'global_discount' => 0,
                'payments' => [[
                    'method' => $data['payment_method'],
                    'amount' => $total,
                ]],
            ], $request->user()->id);
        } catch (\Illuminate\Validation\ValidationException $exception) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => collect($exception->errors())->flatten()->first() ?? 'No fue posible facturar la cita.',
                    'errors' => $exception->errors(),
                ], 422);
            }

            return back()->withErrors($exception->errors());
        }

        if ($request->expectsJson()) {
            return response()->json([
                'sale_id' => $sale->id,
                'ticket_url' => route('sales.ticket', $sale),
            ]);
        }

        return redirect()->route('sales.ticket', $sale)->with('status', "Cita #{$appointment->id} facturada.");
    }

    public function availableDates(Request $request, AppointmentAvailabilityService $availability): JsonResponse
    {
        $companyId = CompanyRules::currentCompanyId();
        abort_unless($companyId, 422, 'No se pudo identificar la compañía.');
        $barberId = $this->requestedBarber($request, $companyId, $availability);
        $appointmentId = $request->integer('except_appointment_id') ?: null;
        $appointment = $appointmentId ? Appointment::query()->findOrFail($appointmentId) : null;
        $appointment?->authorizeManagementBy($request->user());

        $dates = collect(range(0, 30))
            ->map(fn (int $offset) => now()->startOfDay()->addDays($offset))
            ->filter(fn ($date) => $availability->isOpenOnDate($companyId, $date, $barberId))
            ->map(fn ($date) => $date->toDateString())
            ->values();
        if ($appointment && ! $dates->contains($appointment->scheduled_at->toDateString())) {
            $dates->prepend($appointment->scheduled_at->toDateString());
        }

        return response()->json(['dates' => $dates]);
    }

    public function availableSlots(Request $request, AppointmentAvailabilityService $availability): JsonResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date'],
            'except_appointment_id' => ['nullable', 'integer'],
        ]);
        $companyId = CompanyRules::currentCompanyId();
        abort_unless($companyId, 422, 'No se pudo identificar la compañía.');
        $appointmentId = $data['except_appointment_id'] ?? null;
        $appointment = $appointmentId ? Appointment::query()->findOrFail($appointmentId) : null;
        $appointment?->authorizeManagementBy($request->user());
        $isOriginalDate = $appointment && $appointment->scheduled_at->toDateString() === $data['date'];
        abort_unless($isOriginalDate || \Carbon\Carbon::parse($data['date'])->startOfDay()->gte(now()->startOfDay()), 422, 'Selecciona una fecha actual o futura.');

        $barberId = $this->requestedBarber($request, $companyId, $availability);
        $slots = $availability->slots($companyId, $data['date'], $appointmentId, $barberId, max(1, $appointment?->billableServices()->count() ?? 1));
        if ($isOriginalDate && (int) $barberId === (int) $appointment->barber_user_id && ! $slots->contains(fn ($slot) => $slot->equalTo($appointment->scheduled_at))) {
            $slots->prepend($appointment->scheduled_at->copy());
        }

        return response()->json(['slots' => $slots
            ->map(fn ($slot) => ['value' => $slot->format('Y-m-d H:i:s'), 'label' => $slot->format('g:i A')])
            ->values(), 'operating_hours' => $availability->operatingHours($companyId, $data['date'], $barberId)]);
    }

    private function requestedBarber(Request $request, int $companyId, AppointmentAvailabilityService $availability): ?int
    {
        $request->validate(['barber_user_id' => ['nullable', 'integer', 'min:1']]);
        $barberId = $request->integer('barber_user_id') ?: null;
        if ($personalBarberId = $request->user()->personalAppointmentBarberId()) {
            abort_if($barberId && $barberId !== $personalBarberId, 403);

            return $personalBarberId;
        }
        abort_if($barberId && ! $availability->barbers($companyId)->whereKey($barberId)->exists(), 404);

        return $barberId;
    }

    private function formData(User $user, array $extra = []): array
    {
        $appointment = $extra['appointment'] ?? null;
        $personalBarberId = $user->personalAppointmentBarberId();

        return $extra + [
            'customers' => Customer::query()
                ->where(function ($query) use ($appointment) {
                    $query->appointmentClients();
                    if ($appointment) {
                        $query->orWhere('id', $appointment->customer_id);
                    }
                })
                ->orderBy('name')->get(['id', 'name', 'document']),
            'services' => Product::query()->where('is_active', true)->where('product_type', Product::TYPE_SERVICE)->orderBy('name')->get(['id', 'name', 'sale_price']),
            'personalBarberId' => $personalBarberId,
            'barbers' => User::query()
                ->where('company_id', CompanyRules::currentCompanyId())
                ->when($personalBarberId, fn ($query) => $query->whereKey($personalBarberId))
                ->whereHas('roles', fn ($query) => $query->where('name', 'barbero'))
                ->orderBy('name')
                ->get(['id', 'name']),
            'branches' => Branch::query()->orderBy('name')->get(['id', 'name']),
            'statusOptions' => Appointment::statusOptions(),
        ];
    }
}
