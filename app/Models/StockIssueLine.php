<?php

namespace App\Models;

class StockIssueLine extends PlainModel
{
    public $timestamps = false;

    public function stockIssue()
    {
        return $this->belongsTo(StockIssue::class);
    }

    public function item()
    {
        return $this->belongsTo(Item::class);
    }
}
