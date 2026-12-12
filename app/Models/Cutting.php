<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;

class Cutting extends BaseModel
{
    use BelongsToCompany;

    protected $casts = [
        'date' => 'date',
        'ratio' => 'array',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function bundles()
    {
        return $this->hasMany(Bundle::class);
    }

    public function getLabelAttribute(): string
    {
        return (string) ($this->cutting_no ?: '#'.$this->id);
    }
}
