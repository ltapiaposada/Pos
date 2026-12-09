<?php

namespace App\Http\Requests;

use App\Support\OperationalAccess;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage_users') ?? false;
    }

    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'min:2',
                'max:60',
                'regex:/^[\pL][\pL\pN\s-]*$/u',
                function (string $attribute, string $value, \Closure $fail): void {
                    if (in_array(mb_strtolower($value), [...OperationalAccess::BASE_ROLES, 'customer'], true)) {
                        $fail('Este nombre está reservado para un rol base.');
                    }
                },
                Rule::unique('roles', 'name')->where('guard_name', 'web')
                    ->where('company_id', $this->user()->company_id),
            ],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::in(OperationalAccess::permissions()->pluck('name')->all())],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => preg_replace('/\s+/u', ' ', trim((string) $this->input('name'))),
        ]);
    }
}
