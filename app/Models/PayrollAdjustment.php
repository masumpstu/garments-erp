<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\ScopedThroughEmployee;

class PayrollAdjustment extends BaseModel
{
    use BelongsToCompany, ScopedThroughEmployee;

    protected $casts = [
        'month' => 'date',
    ];
}
