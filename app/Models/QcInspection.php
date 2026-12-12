<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;

class QcInspection extends BaseModel
{
    use BelongsToCompany;

    protected $casts = [
        'date' => 'date',
        'defects' => 'array',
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
