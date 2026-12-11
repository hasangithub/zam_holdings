<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DummyInvoice extends Model
{
    protected $fillable = [
        'branch_id',
        'invoice_id',
        'transaction_type',
        'sales_type',
        'currency',
        'dummy_invoice_no',
        'invoice_date',
        'customer_id',
        'customer_name',
        'supplier_id',
        'supplier_name',
        'subtotal',
        'discount',
        'total',
        'note',
        'status',
        'created_by',
    ];

    public function invoice()
    {
        return $this->belongsTo(Sale::class, 'invoice_id');
    }

    public function items()
    {
        return $this->hasMany(DummyInvoiceItem::class);
    }

     public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }
}