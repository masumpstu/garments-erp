<?php

namespace App\Models;

class OrderBreakdown extends PlainModel
{
    public function order()
    {
        return $this->belongsTo(Order::class);
    }
}
