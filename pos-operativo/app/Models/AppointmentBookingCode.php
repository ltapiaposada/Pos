<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AppointmentBookingCode extends Model
{
    protected $fillable = ['company_id', 'token', 'url', 'svg'];
}
