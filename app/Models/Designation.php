<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;

class Designation extends BaseModel
{
    use BelongsToCompany;

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function wageGrade()
    {
        return $this->belongsTo(WageGrade::class);
    }
}
