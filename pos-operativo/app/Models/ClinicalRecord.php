<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ClinicalRecord extends Model
{
    use BelongsToCompany;
    use HasFactory;

    protected $fillable = [
        'company_id',
        'customer_id',
        'created_by_user_id',
        'examined_at',
        'reason_for_consultation',
        'medical_history',
        'ocular_history',
        'examination',
        'diagnosis',
        'treatment_plan',
        'observations',
        'professional_name',
        'professional_license',
        'previous_rx_od', 'previous_rx_oi', 'av_sc_vl_od', 'av_sc_vl_oi', 'av_sc_vl_ao', 'pinhole',
        'av_sc_vp_od', 'av_sc_vp_oi', 'av_sc_vp_ao', 'dominant_eye', 'refraction_od', 'refraction_oi',
        'subjective_od', 'subjective_oi', 'final_rx_od', 'final_rx_oi', 'final_av', 'add_power',
        'pupillary_distance', 'lens_type', 'conduct',
    ];

    protected $casts = [
        'examined_at' => 'datetime',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function medicalOrders()
    {
        return $this->hasMany(MedicalOrder::class);
    }
}
