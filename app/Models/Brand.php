<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;

class Brand extends BaseModel
{
    use BelongsToCompany;

    public function buyer()
    {
        return $this->belongsTo(Buyer::class);
    }
}
