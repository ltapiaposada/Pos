<?php

namespace App\Http\Requests;

use App\Models\Appointment;
use App\Models\Customer;
use App\Models\Product;
use App\Services\AppointmentAvailabilityService;
use App\Support\CompanyRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AppointmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage_appointments');
    }

    public function rules(): array
    {
        return [
            'branch_id' => ['nullable', 'integer', CompanyRules::companyScoped('branches')],
            'customer_id' => ['required', 'integer', CompanyRules::companyScoped('customers')],
            'product_id' => ['required', 'integer', CompanyRules::companyScoped('products')],
            'barber_user_id' => ['nullable', 'integer', CompanyRules::companyScoped('users')],
            'scheduled_at' => ['required', 'date'],
            'duration_minutes' => ['required', 'integer', 'min:5', 'max:480'],
            'status' => ['required', Rule::in(array_keys(Appointment::statusOptions()))],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function after(): array
    {
        return [function ($validator): void {
            $appointment = $this->route('appointment');
            $customerId = $this->integer('customer_id');
            if ($customerId && ! $validator->errors()->has('customer_id')
                && ! ($appointment instanceof Appointment && $customerId === (int) $appointment->customer_id)
                && ! Customer::query()->appointmentClients()->whereKey($customerId)->exists()) {
                $validator->errors()->add('customer_id', 'Selecciona un cliente activo. Los proveedores no pueden agendar citas.');
            }

            $productId = $this->integer('product_id');
            if ($productId && Product::query()->whereKey($productId)->value('product_type') !== Product::TYPE_SERVICE) {
                $validator->errors()->add('product_id', 'Solo los productos de tipo servicio se pueden agendar como cita.');
            }

            $barberUserId = $this->integer('barber_user_id');
            if ($barberUserId && ! app(AppointmentAvailabilityService::class)
                ->barbers(CompanyRules::currentCompanyId())->whereKey($barberUserId)->exists()) {
                $validator->errors()->add('barber_user_id', 'Selecciona un usuario de la compañía con el rol Barbero.');
            }
        }];
    }
}
