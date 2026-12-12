<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;

class Shipment extends BaseModel
{
    use BelongsToCompany;

    protected $casts = [
        'planned_date' => 'date',
        'ex_factory_date' => 'date',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function commercialInvoice()
    {
        return $this->belongsTo(CommercialInvoice::class);
    }
}
