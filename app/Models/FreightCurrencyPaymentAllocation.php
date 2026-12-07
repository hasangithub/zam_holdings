<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FreightCurrencyPaymentAllocation extends Model
{
    protected $fillable = [
        'freight_currency_payment_id',
        'freight_id',
        'amount',
    ];

    public function payment()
    {
        return $this->belongsTo(
            FreightCurrencyPayment::class,
            'freight_currency_payment_id'
        );
    }

    public function freight()
    {
        return $this->belongsTo(Freight::class);
    }
}
