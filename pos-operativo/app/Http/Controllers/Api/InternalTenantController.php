<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\AppointmentBookingCode;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Tax;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Services\SubscriptionAccessService;
use App\Services\AppointmentAvailabilityService;
use App\Support\ColorPalette;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class InternalTenantController extends Controller
{
    public function catalog(Request $request, string $tenantUuid): JsonResponse
    {
        $company = $this->resolveCompany($request, $tenantUuid);
        abort_unless(app(SubscriptionAccessService::class)->canUseService($company), 402, 'El servicio POS no está habilitado o su suscripción no está pagada.');

        $settings = Setting::getValue('business', [], $company->id);
        $settings = is_array($settings) ? $settings : [];
        $currency = trim((string) ($settings['currency'] ?? '')) ?: config('pos.default_currency', 'COP');
        $flatShipping = round((float) ($settings['ecommerce_flat_shipping'] ?? config('pos.ecommerce_flat_shipping', 0)), 2);

        $products = Product::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->where('is_active', true)
            ->where('is_visible_ecommerce', true)
            ->where('product_type', '!=', Product::TYPE_VARIANT)
            ->with(['category:id,name', 'tax:id,rate', 'variants' => fn ($query) => $query
                ->where('is_active', true)
                ->where('is_visible_ecommerce', true)
                ->select(['id', 'parent_product_id', 'name', 'sku', 'sale_price', 'tax_id'])
                ->with('tax:id,rate')])
            ->orderBy('id')
            ->get()
            ->map(fn (Product $product) => [
                'id' => $product->id,
                'name' => $product->name,
                'sku' => $product->sku,
                'product_type' => $product->product_type,
                'description' => $product->description,
                'image_url' => $product->image_url,
                'price' => $product->sale_price,
                'currency' => $currency,
                'tax_rate' => $product->tax?->rate ?? 0,
                'category' => $product->category?->name,
                'variants' => $product->variants->map(fn (Product $variant) => [
                    'id' => $variant->id,
                    'name' => $variant->name,
                    'sku' => $variant->sku,
                    'price' => $variant->sale_price,
                    'tax_rate' => $variant->tax?->rate ?? 0,
                ])->values(),
                'updated_at' => $product->updated_at?->toAtomString(),
            ])->values();

        return response()->json([
            'tenant_uuid' => $company->tenant_uuid,
            'products' => $products,
            'flat_shipping' => $flatShipping,
        ]);
    }

    public function storefrontTheme(Request $request, string $tenantUuid): JsonResponse
    {
        $company = $this->resolveCompany($request, $tenantUuid);
        abort_unless(app(SubscriptionAccessService::class)->canUseService($company), 402, 'El servicio POS no está habilitado o su suscripción no está pagada.');
        $business = Setting::getValue('business', [], $company->id);

        return response()->json([
            'tenant_uuid' => $company->tenant_uuid,
            'palette' => ColorPalette::resolve(is_array($business) ? ($business['color_palette'] ?? null) : null),
        ]);
    }

    public function availability(Request $request, string $tenantUuid): JsonResponse
    {
        $company = $this->resolveCompany($request, $tenantUuid);
        abort_unless(app(SubscriptionAccessService::class)->canUseService($company), 402, 'El servicio POS no está habilitado o su suscripción no está pagada.');
        $branch = Branch::withoutGlobalScopes()->where('company_id', $company->id)->orderBy('id')->firstOrFail();

        $availability = Inventory::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->where('branch_id', $branch->id)
            ->get(['product_id', 'stock'])
            ->map(fn (Inventory $inventory) => [
                'product_id' => $inventory->product_id,
                'stock' => (float) $inventory->stock,
            ])->values();

        return response()->json(['tenant_uuid' => $company->tenant_uuid, 'branch_id' => $branch->id, 'availability' => $availability]);
    }

    public function appointmentBookingCode(Request $request, string $tenantUuid, string $token): JsonResponse
    {
        $company = $this->resolveCompany($request, $tenantUuid);
        $this->requireBookingCode($company, $token);

        return response()->json(['enabled' => true]);
    }

    private function requireBookingCode(Company $company, string $token): void
    {
        $access = app(SubscriptionAccessService::class);
        abort_unless(
            $access->canUseService($company, 'ecommerce')
                && $access->paidActiveSubscriptionsForCompany($company)->first()?->plan_type === 'pos'
                && AppointmentBookingCode::where('company_id', $company->id)->where('token', $token)->exists(),
            404
        );
    }

    public function appointmentSlots(Request $request, string $tenantUuid, AppointmentAvailabilityService $availability): JsonResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'product_id' => ['required_without:product_ids', 'integer', 'prohibits:product_ids'],
            'product_ids' => ['sometimes', 'array', 'min:1', 'list'],
            'product_ids.*' => ['required', 'integer', 'distinct', 'min:1'],
            'barber_user_id' => ['nullable', 'integer', 'min:1'],
            'booking_code' => ['nullable', 'uuid'],
        ]);
        $company = $this->resolveCompany($request, $tenantUuid);
        abort_unless(app(SubscriptionAccessService::class)->canUseService($company), 402);
        if ($data['booking_code'] ?? null) {
            $this->requireBookingCode($company, $data['booking_code']);
        }
        $serviceCount = $this->bookingServices($company, $data)->count();
        $selectedBarber = $this->selectedBarber($company, $data, $availability);

        $barbers = ($data['booking_code'] ?? null) ? $availability->scheduledBarbers($company->id) : collect();
        if ($selectedBarber) {
            $barbers = collect([$selectedBarber]);
        }
        $usesBarbers = $barbers->isNotEmpty();
        $slotsFor = fn (?User $barber) => $availability->slots($company->id, $data['date'], null, $barber?->id, $serviceCount)
            ->map(fn ($slot) => [
                'value' => $slot->format('Y-m-d H:i:s'),
                'label' => $slot->format('g:i A'),
                'barber_id' => $barber?->id,
                'barber_name' => $barber?->name,
            ]);

        return response()->json([
            'tenant_uuid' => $company->tenant_uuid,
            'product_id' => (int) ($data['product_id'] ?? $data['product_ids'][0]),
            'slots' => $usesBarbers ? $barbers->flatMap($slotsFor)->values() : $slotsFor(null),
            'operating_hours' => $usesBarbers
                ? ($selectedBarber ? $availability->operatingHours($company->id, $data['date'], $selectedBarber->id) : [])
                : $availability->operatingHours($company->id, $data['date']),
        ]);
    }

    /** Peluqueros con agenda propia, para que el cliente elija quién lo atiende. */
    public function appointmentBarbers(Request $request, string $tenantUuid, AppointmentAvailabilityService $availability): JsonResponse
    {
        $company = $this->resolveCompany($request, $tenantUuid);
        abort_unless(app(SubscriptionAccessService::class)->canUseService($company), 402);

        return response()->json([
            'barbers' => $availability->scheduledBarbers($company->id)
                ->map(fn (User $barber) => ['id' => $barber->id, 'name' => $barber->name])->values(),
        ]);
    }

    private function selectedBarber(Company $company, array $data, AppointmentAvailabilityService $availability): ?User
    {
        if (! isset($data['barber_user_id'])) {
            return null;
        }

        return $availability->scheduledBarbers($company->id)->firstWhere('id', (int) $data['barber_user_id'])
            ?? abort(422, 'El peluquero no tiene una agenda configurada.');
    }

    public function appointmentDates(Request $request, string $tenantUuid, AppointmentAvailabilityService $availability): JsonResponse
    {
        $data = $request->validate([
            'product_id' => ['required_without:product_ids', 'integer', 'prohibits:product_ids'],
            'product_ids' => ['sometimes', 'array', 'min:1', 'list'],
            'product_ids.*' => ['required', 'integer', 'distinct', 'min:1'],
            'barber_user_id' => ['nullable', 'integer', 'min:1'],
            'booking_code' => ['nullable', 'uuid'],
        ]);
        $company = $this->resolveCompany($request, $tenantUuid);
        abort_unless(app(SubscriptionAccessService::class)->canUseService($company), 402);
        $usesCode = filled($data['booking_code'] ?? null);
        if ($usesCode) {
            $this->requireBookingCode($company, $data['booking_code']);
        }
        $this->bookingServices($company, $data);
        $selectedBarber = $this->selectedBarber($company, $data, $availability);

        $dates = match (true) {
            $selectedBarber !== null => $availability->barberBookingDates($company->id, collect([$selectedBarber])),
            $usesCode => $availability->barberBookingDates($company->id, $availability->scheduledBarbers($company->id)),
            default => collect(range(0, 30))
                ->map(fn (int $offset) => now()->startOfDay()->addDays($offset))
                ->filter(fn ($date) => $availability->isOpenOnDate($company->id, $date))
                ->map(fn ($date) => $date->toDateString())
                ->values(),
        };

        return response()->json(['tenant_uuid' => $company->tenant_uuid, 'dates' => $dates]);
    }

    public function appointmentCandidates(Request $request, string $tenantUuid, AppointmentAvailabilityService $availability): JsonResponse
    {
        $data = $request->validate([
            'booking_code' => ['required', 'uuid'],
            'product_id' => ['required_without:product_ids', 'integer', 'prohibits:product_ids'],
            'product_ids' => ['sometimes', 'array', 'min:1', 'list'],
            'product_ids.*' => ['required', 'integer', 'distinct', 'min:1'],
            'barber_user_id' => ['nullable', 'integer', 'min:1'],
            'customer_external_uuid' => ['required_without:guest_key', 'nullable', 'uuid'],
            'guest_key' => ['nullable', 'string', 'size:64', 'regex:/^[a-f0-9]+$/'],
        ]);
        $company = $this->resolveCompany($request, $tenantUuid);
        $this->requireBookingCode($company, $data['booking_code']);
        $services = $this->bookingServices($company, $data);
        $services->load('tax');
        $quotedTotal = round($services->sum(fn (Product $service) => (float) $service->sale_price
            + round((float) $service->sale_price * (float) ($service->tax?->rate ?? 0) / 100, 2)), 2);
        $customer = $this->appointmentCustomer($company, $data);
        $guestKey = $data['guest_key'] ?? null;

        $slots = $availability->scheduledBarbers($company->id)
            ->when(isset($data['barber_user_id']), fn ($barbers) => $barbers->where('id', $data['barber_user_id']))
            ->map(function (User $barber) use ($availability, $company, $customer, $guestKey, $services, $quotedTotal): ?array {
                $slot = $availability->nextBarberSlot($company->id, $barber, $customer->id, $guestKey, $services->count());

                return $slot ? [
                    'barber_id' => $barber->id,
                    'barber_name' => $barber->name,
                    'scheduled_at' => $slot->toDateTimeString(),
                    'label' => $slot->locale('es')->isoFormat('dddd D [de] MMMM [de] YYYY, h:mm a'),
                    'duration_minutes' => $availability->slotMinutes($company->id, $slot, $barber->id) * $services->count(),
                    'services' => $services->pluck('name')->values(),
                    'total' => $quotedTotal,
                ] : null;
            })->filter()->values();

        return response()->json(['slots' => $slots]);
    }

    /** Crea una reserva web sin convertirla todavía en una venta o factura. */
    public function storeAppointment(Request $request, string $tenantUuid, AppointmentAvailabilityService $availability): JsonResponse
    {
        $data = $request->validate([
            'customer_external_uuid' => ['required_without:guest_key', 'nullable', 'uuid'],
            'booking_code' => ['required_if_accepted:next_available', 'required_with:guest_key', 'nullable', 'uuid'],
            'barber_user_id' => ['required_with:booking_code', 'nullable', 'integer', 'min:1'],
            'guest_key' => ['nullable', 'string', 'size:64', 'regex:/^[a-f0-9]+$/'],
            'guest_name' => ['required_with:guest_key', 'nullable', 'string', 'min:2', 'max:120'],
            'product_id' => ['required_without:product_ids', 'integer', 'prohibits:product_ids'],
            'product_ids' => ['sometimes', 'array', 'min:1', 'list'],
            'product_ids.*' => ['required', 'integer', 'distinct', 'min:1'],
            'scheduled_at' => ['required', 'date', 'after:now'],
            'notes' => ['nullable', 'string', 'max:500'],
            'next_available' => ['nullable', 'boolean'],
        ]);
        $company = $this->resolveCompany($request, $tenantUuid);
        abort_unless(app(SubscriptionAccessService::class)->canUseService($company), 402);
        if ($data['booking_code'] ?? null) {
            $this->requireBookingCode($company, $data['booking_code']);
            abort_if(\Carbon\Carbon::parse($data['scheduled_at'])->gt(today()->addDays(30)->endOfDay()),
                422, 'Selecciona una fecha dentro de los próximos 30 días.');
        }
        $availability->ensureDefaults($company->id);

        $appointment = DB::transaction(function () use ($company, $data, $availability): Appointment {
            $availability->lockBookingCalendar($company->id);
            $guestKey = $data['guest_key'] ?? null;
            $barberId = isset($data['barber_user_id']) ? (int) $data['barber_user_id'] : null;
            $barber = $barberId ? $availability->barbers($company->id)->findOrFail($barberId) : null;
            $scheduledBarbers = $availability->scheduledBarbers($company->id);
            abort_if($barber && ! $scheduledBarbers->contains('id', $barber->id), 422, 'El peluquero no tiene una agenda configurada.');
            // Si la barbería ya trabaja con agendas por peluquero, cada reserva debe indicar quién atiende.
            abort_if(! $barber && $scheduledBarbers->isNotEmpty(), 422, 'Selecciona el peluquero que te atenderá.');
            $customer = $this->appointmentCustomer($company, $data);
            $services = $this->bookingServices($company, $data);
            $serviceCount = $services->count();

            if (($data['next_available'] ?? false) || filled($data['booking_code'] ?? null)) {
                $firstSlot = $availability->nextBarberSlot($company->id, $barber, $customer->id, $guestKey, $serviceCount);
                abort_unless(
                    $firstSlot?->equalTo($data['scheduled_at']),
                    422,
                    'La disponibilidad cambió. Revisa el nuevo cupo antes de confirmar.'
                );
            }

            abort_if(
                $availability->customerHasActiveAppointmentOnDate($company->id, $customer->id, $data['scheduled_at'], null, $guestKey),
                422,
                $guestKey ? 'Ya apartaste un cupo para ese día desde este navegador.' : 'Este cliente ya tiene una cita asignada para ese día.'
            );
            abort_unless(
                $availability->isAvailable($company->id, $data['scheduled_at'], null, $barberId, $serviceCount),
                422,
                'Ese horario ya no está disponible. Selecciona otro horario.'
            );

            $appointment = Appointment::withoutGlobalScopes()->create([
                'company_id' => $company->id,
                'branch_id' => $barber?->branch_id ?? Branch::withoutGlobalScopes()->where('company_id', $company->id)->orderBy('id')->value('id'),
                'customer_id' => $customer->id,
                'product_id' => $services->first()->id,
                'barber_user_id' => $barberId,
                'guest_key' => $guestKey,
                'guest_name' => $guestKey ? trim((string) $data['guest_name']) : null,
                'scheduled_at' => $data['scheduled_at'],
                'duration_minutes' => $availability->slotMinutes($company->id, $data['scheduled_at'], $barberId) * $serviceCount,
                'status' => Appointment::STATUS_PENDING,
                'source' => filled($data['booking_code'] ?? null) ? 'qr' : 'ecommerce',
                'notes' => $data['notes'] ?? null,
            ]);
            if ($serviceCount > 1) {
                $appointment->services()->attach($services->modelKeys());
            }

            return $appointment;
        }, 3);

        return response()->json([
            'appointment' => [
                'id' => $appointment->id,
                'scheduled_at' => $appointment->scheduled_at->toAtomString(),
                'status' => $appointment->status,
            ],
        ], 201);
    }

    private function appointmentCustomer(Company $company, array $data): Customer
    {
        return Customer::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->whereNull('deleted_at')
            ->where('is_active', true)
            ->when($data['guest_key'] ?? null,
                fn ($query) => $query->where('document', '222222222222'),
                fn ($query) => $query->where('external_customer_uuid', $data['customer_external_uuid']),
            )->firstOrFail();
    }

    private function bookingServices(Company $company, array $data): \Illuminate\Database\Eloquent\Collection
    {
        $ids = $data['product_ids'] ?? [(int) $data['product_id']];

        return Product::query()->where('company_id', $company->id)->where('is_active', true)
            ->where('is_visible_ecommerce', true)->where('product_type', Product::TYPE_SERVICE)
            ->orderBy('id')->findOrFail($ids);
    }

    public function customerAppointments(Request $request, string $tenantUuid, string $externalCustomerUuid): JsonResponse
    {
        $company = $this->resolveCompany($request, $tenantUuid);
        abort_unless(app(SubscriptionAccessService::class)->canUseService($company), 402, 'El servicio POS no está habilitado o su suscripción no está pagada.');
        $customer = Customer::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->where('external_customer_uuid', $externalCustomerUuid)
            ->firstOrFail();

        return response()->json(['appointments' => Appointment::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->where('customer_id', $customer->id)
            ->with(['product:id,name', 'services'])
            ->orderByDesc('scheduled_at')
            ->get()
            ->map(fn (Appointment $appointment) => [
                'id' => $appointment->id,
                'service' => $appointment->serviceNames(),
                'scheduled_at' => $appointment->scheduled_at->toAtomString(),
                'status' => $appointment->status,
                'can_cancel' => in_array($appointment->status, [Appointment::STATUS_PENDING, Appointment::STATUS_CONFIRMED], true)
                    && $appointment->scheduled_at->isFuture(),
            ])->values()]);
    }

    public function cancelCustomerAppointment(Request $request, string $tenantUuid, string $externalCustomerUuid, int $appointmentId): JsonResponse
    {
        $company = $this->resolveCompany($request, $tenantUuid);
        abort_unless(app(SubscriptionAccessService::class)->canUseService($company), 402, 'El servicio POS no está habilitado o su suscripción no está pagada.');
        $customer = Customer::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->where('external_customer_uuid', $externalCustomerUuid)
            ->firstOrFail();
        $appointment = Appointment::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->where('customer_id', $customer->id)
            ->findOrFail($appointmentId);

        abort_unless(
            in_array($appointment->status, [Appointment::STATUS_PENDING, Appointment::STATUS_CONFIRMED], true)
                && $appointment->scheduled_at->isFuture(),
            422,
            'Esta cita ya no se puede cancelar.'
        );
        $appointment->update(['status' => Appointment::STATUS_CANCELLED]);

        return response()->json(['appointment' => [
            'id' => $appointment->id,
            'status' => $appointment->status,
        ]]);
    }

    public function provision(Request $request): JsonResponse
    {
        $data = $request->validate([
            'tenant_uuid' => ['required', 'uuid'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:255'],
            'admin' => ['nullable', 'array'],
            'admin.name' => ['nullable', 'string', 'max:255'],
            'admin.email' => ['nullable', 'email', 'max:255'],
            'admin.password' => ['nullable', 'string', 'min:8'],
        ]);

        // Administración es la única dueña de la compañía. POS solo crea sus
        // recursos operativos usando el mismo company_id lógico. El fallback
        // local existe únicamente para las pruebas aisladas del POS.
        $company = app()->environment('testing')
            ? Company::withoutGlobalScopes()->firstOrCreate(
                ['tenant_uuid' => $data['tenant_uuid']],
                [
                    'name' => $data['name'],
                    'email' => $data['email'] ?? null,
                    'phone' => $data['phone'] ?? null,
                    'address' => $data['address'] ?? null,
                    'status' => Company::STATUS_ACTIVE,
                ]
            )
            : Company::withoutGlobalScopes()->where('tenant_uuid', $data['tenant_uuid'])->firstOrFail();

        abort_unless(app(SubscriptionAccessService::class)->canUseService($company), 422, 'El servicio POS debe estar habilitado y tener una suscripción pagada antes de aprovisionar.');

        DB::transaction(function () use ($data, $company): void {

            $this->ensureDefaultTaxes($company->id);
            app(AppointmentAvailabilityService::class)->ensureDefaults($company->id);

            $branch = Branch::withoutGlobalScopes()->firstOrCreate(
                ['company_id' => $company->id, 'code' => 'PRN-'.strtoupper(Str::substr($company->tenant_uuid, 0, 8))],
                ['name' => 'Sucursal Principal', 'address' => $company->address, 'phone' => $company->phone]
            );

            $admin = $data['admin'] ?? [];
            if (! empty($admin['email'])) {
                $principal = User::withoutGlobalScopes()->firstOrCreate(
                    ['company_id' => $company->id, 'email' => $admin['email']],
                    [
                        'branch_id' => $branch->id,
                        'name' => $admin['name'] ?? 'Administrador',
                        'password' => Hash::make($admin['password'] ?? Str::password(32)),
                    ]
                );
                $principal->assignRole('admin');
            }

        });

        return response()->json(['tenant_uuid' => $company->tenant_uuid, 'company_id' => $company->id], 201);
    }

    private function ensureDefaultTaxes(int $companyId): void
    {
        if (Tax::withoutGlobalScopes()->where('company_id', $companyId)->where('is_active', true)->exists()) {
            return;
        }

        Tax::withoutGlobalScopes()->firstOrCreate(
            ['company_id' => $companyId, 'name' => 'IVA 19%'],
            ['rate' => 19.00, 'is_active' => true],
        );
        Tax::withoutGlobalScopes()->firstOrCreate(
            ['company_id' => $companyId, 'name' => 'Exento 0%'],
            ['rate' => 0, 'is_active' => true],
        );
    }

    private function resolveCompany(Request $request, string $tenantUuid): Company
    {
        $company = Company::withoutGlobalScopes()->where('tenant_uuid', $tenantUuid)->firstOrFail();
        $request->attributes->set('public_company_id', $company->id);
        $request->attributes->set('public_company', $company);

        return $company;
    }
}
