<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;

class Section extends BaseModel
{
    use BelongsToCompany;

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function lines()
    {
        return $this->hasMany(Line::class);
    }
}
