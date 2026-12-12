<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;

class LinePlan extends BaseModel
{
    use BelongsToCompany;

    protected $casts = [
        'date' => 'date',
    ];

    public function line()
    {
        return $this->belongsTo(Line::class);
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }
}
