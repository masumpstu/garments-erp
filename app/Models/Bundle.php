<?php

namespace App\Models;

class Bundle extends PlainModel
{
    public function cutting()
    {
        return $this->belongsTo(Cutting::class);
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }
}
