<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;

class Carton extends BaseModel
{
    use BelongsToCompany;

    public function order()
    {
        return $this->belongsTo(Order::class);
    }
}
