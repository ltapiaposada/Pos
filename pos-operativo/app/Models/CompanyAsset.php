<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CompanyAsset extends Model
{
    use BelongsToCompany;
    use HasFactory;

    public const TYPE_LOGO = 'logo';
    public const TYPE_PAYMENT_QR = 'payment_qr';

    protected $fillable = ['company_id', 'type', 'disk', 'path', 'url'];
}
