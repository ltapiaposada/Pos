<?php

namespace App\Http\Requests;

use App\Support\CompanyRules;
use Illuminate\Foundation\Http\FormRequest;

class CashRegisterCloseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('close_cash_register');
    }

    public function rules(): array
    {
        return [
            'branch_id' => ['required', 'integer', CompanyRules::companyScoped('branches')],
            'closing_amount' => ['required', 'numeric', 'min:0'],
            'difference_reason' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'branch_id.*' => 'Selecciona una sucursal válida de tu empresa.',
            'closing_amount.*' => 'Ingresa un monto contado válido, igual o mayor que cero.',
            'difference_reason.max' => 'El motivo de la diferencia admite hasta 500 caracteres.',
        ];
    }
}
