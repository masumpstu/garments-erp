<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;

class Department extends BaseModel
{
    use BelongsToCompany;

    public function sections()
    {
        return $this->hasMany(Section::class);
    }

    public function employees()
    {
        return $this->hasMany(Employee::class);
    }
}
