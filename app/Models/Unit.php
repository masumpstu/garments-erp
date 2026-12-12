<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;

class Unit extends BaseModel
{
    use BelongsToCompany;

    public array $scopeColumns = ['factory_id'];

    public function factory()
    {
        return $this->belongsTo(Factory::class);
    }

    public function lines()
    {
        return $this->hasMany(Line::class);
    }
}
