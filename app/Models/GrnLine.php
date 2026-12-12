<?php

namespace App\Models;

class GrnLine extends PlainModel
{
    public $timestamps = false;

    public function grn()
    {
        return $this->belongsTo(Grn::class);
    }

    public function item()
    {
        return $this->belongsTo(Item::class);
    }
}
