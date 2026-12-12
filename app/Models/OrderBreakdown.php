<?php

namespace App\Models;

class OrderBreakdown extends PlainModel
{
    public $timestamps = false;

    public function order()
    {
        return $this->belongsTo(Order::class);
    }
}
