<?php

namespace App\Http\Requests;

use App\Support\CompanyRules;
use Illuminate\Foundation\Http\FormRequest;

class ClinicalRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage_optometry_records');
    }

    public function rules(): array
    {
        return [
            'customer_id' => ['required', 'integer', CompanyRules::companyScoped('customers')],
            'examined_at' => ['required', 'date'],
            'reason_for_consultation' => ['required', 'string'],
            'medical_history' => ['nullable', 'string'],
            'ocular_history' => ['nullable', 'string'],
            'examination' => ['nullable', 'string'],
            'diagnosis' => ['nullable', 'string'],
            'treatment_plan' => ['nullable', 'string'],
            'observations' => ['nullable', 'string'],
            'professional_name' => ['nullable', 'string', 'max:255'],
            'professional_license' => ['nullable', 'string', 'max:255'],
            'previous_rx_od' => ['nullable', 'string'], 'previous_rx_oi' => ['nullable', 'string'],
            'av_sc_vl_od' => ['nullable', 'string', 'max:40'], 'av_sc_vl_oi' => ['nullable', 'string', 'max:40'],
            'av_sc_vl_ao' => ['nullable', 'string', 'max:40'], 'pinhole' => ['nullable', 'string', 'max:40'],
            'av_sc_vp_od' => ['nullable', 'string', 'max:40'], 'av_sc_vp_oi' => ['nullable', 'string', 'max:40'],
            'av_sc_vp_ao' => ['nullable', 'string', 'max:40'], 'dominant_eye' => ['nullable', 'string', 'max:40'],
            'refraction_od' => ['nullable', 'string'], 'refraction_oi' => ['nullable', 'string'],
            'subjective_od' => ['nullable', 'string'], 'subjective_oi' => ['nullable', 'string'],
            'final_rx_od' => ['nullable', 'string'], 'final_rx_oi' => ['nullable', 'string'],
            'final_av' => ['nullable', 'string', 'max:40'], 'add_power' => ['nullable', 'string', 'max:40'],
            'pupillary_distance' => ['nullable', 'string', 'max:40'], 'lens_type' => ['nullable', 'string', 'max:255'],
            'conduct' => ['nullable', 'string'],
        ];
    }
}
