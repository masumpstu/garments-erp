<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;

class ProductionEntry extends BaseModel
{
    use BelongsToCompany;

    protected $casts = [
        'date' => 'date',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function line()
    {
        return $this->belongsTo(Line::class);
    }
}
