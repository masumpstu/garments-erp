<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;

class Line extends BaseModel
{
    use BelongsToCompany;

    public array $scopeColumns = ['factory_id', 'unit_id'];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function factory()
    {
        return $this->belongsTo(Factory::class);
    }

    public function unit()
    {
        return $this->belongsTo(Unit::class);
    }

    public function section()
    {
        return $this->belongsTo(Section::class);
    }

    public function employees()
    {
        return $this->hasMany(Employee::class);
    }
}
