<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Appointment;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use App\Services\EcommerceEventPublisher;
use App\Services\EcommerceOrderService;
use App\Services\SubscriptionAccessService;
use App\Services\AppointmentAvailabilityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InternalOrderController extends Controller
{
    public function store(Request $request, EcommerceOrderService $orders, EcommerceEventPublisher $events, AppointmentAvailabilityService $availability): JsonResponse
    {
        $data = $request->validate([
            'external_order_uuid' => ['required', 'uuid'],
            'tenant_uuid' => ['required', 'uuid'],
            'customer' => ['required', 'array'],
            'customer.external_customer_uuid' => ['required', 'uuid'],
            'customer.name' => ['required', 'string', 'max:255'],
            'customer.email' => ['nullable', 'email', 'max:255'],
            'customer.phone' => ['nullable', 'string', 'max:32'],
            'customer.address' => ['nullable', 'string', 'max:255'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0'],
            'items.*.appointment_at' => ['nullable', 'date', 'after:now'],
            'payment_method' => ['nullable', 'string', 'max:30'],
            'payment_reference' => ['nullable', 'string', 'max:100'],
            'delivery_address' => ['nullable', 'string', 'max:255'],
            'coupon_code' => ['nullable', 'string', 'max:50'],
            'expected_total_before_coupon' => ['nullable', 'numeric', 'min:0', 'required_with:expected_currency'],
            'expected_currency' => ['nullable', 'string', 'max:10', 'required_with:expected_total_before_coupon'],
            'customer_note' => ['nullable', 'string', 'max:500'],
        ]);

        $existing = Sale::withoutGlobalScopes()->where('external_order_uuid', $data['external_order_uuid'])->first();
        if ($existing) {
            return $this->saleResponse($existing);
        }

        $company = Company::withoutGlobalScopes()->where('tenant_uuid', $data['tenant_uuid'])->firstOrFail();
        abort_unless(app(SubscriptionAccessService::class)->canUseService($company), 402, 'El servicio POS no está habilitado o su suscripción no está pagada.');
        $request->attributes->set('public_company_id', $company->id);
        $request->attributes->set('public_company', $company);

        $sale = DB::transaction(function () use ($data, $company, $orders, $availability): Sale {
            $customer = Customer::withoutGlobalScopes()->firstOrCreate(
                ['company_id' => $company->id, 'external_customer_uuid' => $data['customer']['external_customer_uuid']],
                [
                    'name' => $data['customer']['name'],
                    'email' => $data['customer']['email'] ?? null,
                    'phone' => $data['customer']['phone'] ?? null,
                    'address' => $data['customer']['address'] ?? null,
                    'is_active' => true,
                ]
            );
            $customer->fill([
                'name' => $data['customer']['name'],
                'email' => $data['customer']['email'] ?? $customer->email,
                'phone' => $data['customer']['phone'] ?? $customer->phone,
                'address' => $data['customer']['address'] ?? $customer->address,
            ])->save();

            $integrationUser = User::withoutGlobalScopes()->where('company_id', $company->id)->orderBy('id')->firstOrFail();

            $sale = $orders->createOrder(
                cartItems: $data['items'],
                customerId: $customer->id,
                userId: $integrationUser->id,
                paymentMethod: $data['payment_method'] ?? 'transfer',
                paymentReference: $data['payment_reference'] ?? null,
                deliveryAddress: $data['delivery_address'] ?? null,
                couponCode: $data['coupon_code'] ?? null,
                customerNote: $data['customer_note'] ?? null,
                externalOrderUuid: $data['external_order_uuid'],
                expectedTotalBeforeCoupon: isset($data['expected_total_before_coupon']) ? (float) $data['expected_total_before_coupon'] : null,
                expectedCurrency: $data['expected_currency'] ?? null,
            );

            foreach ($data['items'] as $item) {
                if (empty($item['appointment_at'])) {
                    continue;
                }

                $product = Product::withoutGlobalScopes()
                    ->where('company_id', $company->id)
                    ->find($item['product_id']);
                if (! $product || $product->product_type !== Product::TYPE_SERVICE) {
                    throw ValidationException::withMessages(['items' => 'Solo los servicios pueden reservarse como cita.']);
                }
                if ((float) $item['quantity'] !== 1.0) {
                    throw ValidationException::withMessages(['items' => 'Cada cita debe corresponder a un solo servicio.']);
                }
                if (! $availability->isAvailable($company->id, $item['appointment_at'])) {
                    throw ValidationException::withMessages(['items' => 'Ese horario ya no está disponible. Selecciona otro horario.']);
                }

                Appointment::withoutGlobalScopes()->create([
                    'company_id' => $company->id,
                    'branch_id' => $sale->branch_id,
                    'customer_id' => $customer->id,
                    'product_id' => $product->id,
                    'sale_id' => $sale->id,
                    'scheduled_at' => $item['appointment_at'],
                    'duration_minutes' => $availability->slotMinutes($company->id, $item['appointment_at']),
                    'status' => Appointment::STATUS_PENDING,
                    'source' => 'ecommerce',
                    'notes' => $data['customer_note'] ?? null,
                ]);
            }

            return $sale;
        });

        // The storefront is waiting for this response to save the new order.
        $events->record('pos.order.created', ['external_order_uuid' => $sale->external_order_uuid, 'status' => $sale->status]);

        return $this->saleResponse($sale, 201);
    }

    public function updateStatus(Request $request, string $externalOrderUuid, EcommerceEventPublisher $events): JsonResponse
    {
        $data = $request->validate(['status' => ['required', 'in:pending,processing,shipped,delivered,cancelled']]);
        $sale = Sale::withoutGlobalScopes()->where('external_order_uuid', $externalOrderUuid)->firstOrFail();
        $company = Company::withoutGlobalScopes()->findOrFail($sale->company_id);
        abort_unless(app(SubscriptionAccessService::class)->canUseService($company), 402, 'El servicio POS no está habilitado o su suscripción no está pagada.');
        $sale->update(['status' => $data['status']]);

        $eventUuid = $events->record('pos.order.status_changed', ['external_order_uuid' => $sale->external_order_uuid, 'status' => $sale->status]);
        $events->publish($eventUuid);

        return $this->saleResponse($sale);
    }

    private function saleResponse(Sale $sale, int $status = 200): JsonResponse
    {
        return response()->json([
            'external_order_uuid' => $sale->external_order_uuid,
            'pos_sale_id' => $sale->id,
            'status' => $sale->status,
            'total' => $sale->total,
            'currency' => $sale->currency,
        ], $status);
    }
}
