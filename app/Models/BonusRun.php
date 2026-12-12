<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;

class BonusRun extends BaseModel
{
    use BelongsToCompany;

    protected $casts = [
        'festival_date' => 'date',
        'prorate_below' => 'boolean',
    ];

    public function items()
    {
        return $this->hasMany(BonusItem::class);
    }
}
