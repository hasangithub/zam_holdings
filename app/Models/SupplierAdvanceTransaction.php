<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SupplierAdvanceTransaction extends Model
{
    protected $fillable = [
        'branch_id',
        'supplier_id',
        'date',
        'type',
        'amount',
        'purchase_payment_id',
        'reference_no',
        'description',
        'created_by',
    ];

    protected $casts = [
        'date' => 'date',
        'amount' => 'decimal:2',
    ];

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function purchasePayment()
    {
        return $this->belongsTo(
            PurchasePayment::class,
            'purchase_payment_id'
        );
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
