<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;

class IncrementRun extends BaseModel
{
    use BelongsToCompany;

    protected $casts = [
        'effective_from' => 'date',
    ];

    public function items()
    {
        return $this->hasMany(IncrementItem::class);
    }
}
