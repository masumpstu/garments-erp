<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;

class FinalInspection extends BaseModel
{
    use BelongsToCompany;

    protected $casts = [
        'date' => 'date',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }
}
