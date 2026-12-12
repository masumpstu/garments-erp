<?php

namespace App\Models;

class TnaTask extends BaseModel
{
    protected $casts = [
        'planned_start' => 'date',
        'planned_date' => 'date',
        'actual_date' => 'date',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }
}
