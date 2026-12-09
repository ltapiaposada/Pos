<?php

namespace App\Http\Requests;

use App\Models\MedicalOrder;
use App\Support\CompanyRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MedicalOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage_optometry_orders');
    }

    public function rules(): array
    {
        return [
            'customer_id' => ['required', 'integer', CompanyRules::companyScoped('customers')],
            'clinical_record_id' => ['nullable', 'integer', CompanyRules::companyScoped('clinical_records')],
            'ordered_at' => ['required', 'date'],
            'status' => ['required', Rule::in(array_keys(MedicalOrder::statusOptions()))],
            'prescription_details' => ['nullable', 'string'],
            'usage_instructions' => ['nullable', 'string'],
            'observations' => ['nullable', 'string'],
            'professional_name' => ['nullable', 'string', 'max:255'],
            'professional_license' => ['nullable', 'string', 'max:255'],
            'av_sc_vl_od' => ['nullable', 'string', 'max:40'], 'av_sc_vl_oi' => ['nullable', 'string', 'max:40'],
            'av_sc_vp_od' => ['nullable', 'string', 'max:40'], 'av_sc_vp_oi' => ['nullable', 'string', 'max:40'],
            'sphere_od' => ['nullable', 'string', 'max:40'], 'sphere_oi' => ['nullable', 'string', 'max:40'],
            'cylinder_od' => ['nullable', 'string', 'max:40'], 'cylinder_oi' => ['nullable', 'string', 'max:40'],
            'axis_od' => ['nullable', 'string', 'max:40'], 'axis_oi' => ['nullable', 'string', 'max:40'],
            'av_cc_vl_od' => ['nullable', 'string', 'max:40'], 'av_cc_vl_oi' => ['nullable', 'string', 'max:40'],
            'add_od' => ['nullable', 'string', 'max:40'], 'add_oi' => ['nullable', 'string', 'max:40'],
            'av_cc_vp_od' => ['nullable', 'string', 'max:40'], 'av_cc_vp_oi' => ['nullable', 'string', 'max:40'],
            'pupillary_distance' => ['nullable', 'string', 'max:40'], 'diagnosis' => ['nullable', 'string'],
            'lens_type' => ['nullable', 'string', 'max:255'],
        ];
    }
}
