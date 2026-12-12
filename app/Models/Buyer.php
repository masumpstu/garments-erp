<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;

class Buyer extends BaseModel
{
    use BelongsToCompany;

    public function brands()
    {
        return $this->hasMany(Brand::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }
}
