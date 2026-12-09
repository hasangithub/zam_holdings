<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StaffLoanRepayment extends Model
{
    protected $fillable = [
        'staff_loan_id',
        'repayment_date',
        'amount',
        'reference',
        'notes',
        'source',
        'payroll_id',
        'created_by',
    ];

    protected $casts = [
        'repayment_date' => 'date',
        'amount' => 'decimal:2',
    ];

    public function staffLoan()
    {
        return $this->belongsTo(StaffLoan::class);
    }
}
