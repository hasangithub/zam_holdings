<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DummyInvoiceItem extends Model
{
    protected $fillable = [
        'dummy_invoice_id',
        'source_sale_item_id',
        'source_purchase_item_id',
        'item_id',
        'description',
        'qty',
        'unit_price',
        'total',
    ];

    public function dummyInvoice()
    {
        return $this->belongsTo(DummyInvoice::class);
    }

    public function item()
    {
        return $this->belongsTo(Item::class);
    }
}