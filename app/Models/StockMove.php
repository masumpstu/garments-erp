<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;

class StockMove extends PlainModel
{
    use BelongsToCompany;

    protected $casts = [
        'date' => 'date',
    ];

    public function item()
    {
        return $this->belongsTo(Item::class);
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }
}
