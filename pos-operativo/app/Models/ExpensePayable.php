<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;

class ExpensePayable extends Model
{
    use BelongsToCompany;

    protected $fillable = ['company_id', 'journal_entry_id', 'branch_id', 'supplier_id', 'amount'];

    protected $casts = ['amount' => 'decimal:2'];

    public function journalEntry()
    {
        return $this->belongsTo(JournalEntry::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function supplier()
    {
        return $this->belongsTo(Customer::class, 'supplier_id')->withTrashed();
    }

    public function payments()
    {
        return $this->hasMany(ExpensePayment::class);
    }

    public function activePayments()
    {
        return $this->payments()->whereNull('voided_at');
    }
}
