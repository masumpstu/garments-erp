<?php

namespace App\Models;

class Company extends BaseModel
{
    public function factories()
    {
        return $this->hasMany(Factory::class);
    }

    public function units()
    {
        return $this->hasMany(Unit::class);
    }
}
