<?php

namespace App\Models;

class RequisitionLine extends PlainModel
{
    public $timestamps = false;

    public function requisition()
    {
        return $this->belongsTo(Requisition::class);
    }

    public function item()
    {
        return $this->belongsTo(Item::class);
    }
}
