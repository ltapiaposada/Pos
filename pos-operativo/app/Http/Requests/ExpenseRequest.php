<?php

namespace App\Http\Requests;

use App\Models\AccountingAccount;
use App\Models\Customer;
use App\Support\CompanyRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ExpenseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage_accounting');
    }

    public function rules(): array
    {
        return [
            'expense_date' => ['required', 'date'],
            'expense_account_id' => ['required', 'integer', CompanyRules::companyScoped('accounting_accounts')],
            'payment_method' => ['required', 'in:cash,bank,credit'],
            'branch_id' => ['nullable', 'integer', CompanyRules::companyScoped('branches'), 'required_if:payment_method,cash,credit'],
            'supplier_id' => [
                'exclude_unless:payment_method,credit', 'required', 'integer',
                CompanyRules::companyScoped('customers')->where('contact_type', Customer::TYPE_SUPPLIER)
                    ->where('is_active', true)->withoutTrashed(),
            ],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'description' => ['required', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'supplier_id.required' => 'Selecciona el proveedor del gasto a crédito.',
            'supplier_id.exists' => 'Selecciona un proveedor activo de esta empresa.',
            'branch_id.required_if' => 'Selecciona una sucursal para este gasto.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $account = AccountingAccount::query()->find((int) $this->input('expense_account_id'));
            if (! $account || ! $account->is_active || ! $account->is_postable || $account->type !== AccountingAccount::TYPE_EXPENSE) {
                $validator->errors()->add('expense_account_id', 'Selecciona una cuenta de gasto activa y movible.');
            }
        });
    }
}
