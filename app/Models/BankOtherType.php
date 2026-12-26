<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BankOtherType extends Model
{
    protected $fillable = [
        'branch_id',
        'name',
        'sub_ledger_id',
        'status',
    ];

    public function subLedger()
    {
        return $this->belongsTo(SubLedger::class);
    }

    public function entries()
    {
        return $this->hasMany(BankOtherEntry::class);
    }

    public function getTotalEntryAttribute()
    {
        return $this->entries()
            ->where('type', 'entry')
            ->sum('amount');
    }

    public function getTotalPaymentAttribute()
    {
        return $this->entries()
            ->where('type', 'payment')
            ->sum('amount');
    }

    public function getBalanceAttribute()
    {
        return $this->total_entry - $this->total_payment;
    }
}