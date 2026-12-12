<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;

class Factory extends BaseModel
{
    use BelongsToCompany;

    public function units()
    {
        return $this->hasMany(Unit::class);
    }
}
