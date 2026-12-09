<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StaffLoan extends Model
{
    protected $fillable = [
        'branch_id',
        'employee_id',
        'loan_no',
        'loan_date',
        'amount',
        'description',
        'status',
        'created_by',
    ];

    protected $casts = [
        'loan_date' => 'date',
        'amount' => 'decimal:2',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function repayments()
    {
        return $this->hasMany(StaffLoanRepayment::class);
    }

    public function getTotalRepaidAttribute()
    {
        return $this->repayments()->sum('amount');
    }

    public function getOutstandingAttribute()
    {
        return max(0, (float) $this->amount - (float) $this->total_repaid);
    }
}
