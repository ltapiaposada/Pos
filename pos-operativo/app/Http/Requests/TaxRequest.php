<?php

namespace App\Http\Requests;

use App\Models\Tax;
use App\Support\CompanyRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TaxRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage_settings');
    }

    public function rules(): array
    {
        $tax = $this->route('tax');
        $companyId = CompanyRules::currentCompanyId();

        return [
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('taxes', 'name')
                    ->where(fn ($query) => $query->where('company_id', $companyId))
                    ->ignore($tax instanceof Tax ? $tax->id : null),
            ],
            'rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['is_active' => $this->boolean('is_active')]);
    }
}
