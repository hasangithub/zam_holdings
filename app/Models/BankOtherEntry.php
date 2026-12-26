<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BankOtherEntry extends Model
{
    protected $fillable = [
        'branch_id',
        'bank_other_type_id',
        'date',
        'type',
        'amount',
        'payment_sub_ledger_id',
        'reference_no',
        'description',
        'journal_entry_id',
        'created_by',
    ];

    protected $casts = [
        'date' => 'date',
        'amount' => 'decimal:2',
    ];

    public function bankOtherType()
    {
        return $this->belongsTo(BankOtherType::class);
    }

    public function paymentSubLedger()
    {
        return $this->belongsTo(SubLedger::class, 'payment_sub_ledger_id');
    }
}