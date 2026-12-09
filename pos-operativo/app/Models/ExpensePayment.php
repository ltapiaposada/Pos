<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;

class ExpensePayment extends Model
{
    use BelongsToCompany;

    protected $fillable = [
        'company_id', 'journal_entry_id', 'reversal_entry_id', 'method', 'amount',
        'reference', 'paid_at', 'voided_at', 'void_reason',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'paid_at' => 'datetime',
        'voided_at' => 'datetime',
    ];
}
