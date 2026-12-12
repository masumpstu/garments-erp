<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\ScopedThroughEmployee;

class HrAction extends BaseModel
{
    use BelongsToCompany, ScopedThroughEmployee;

    protected $casts = [
        'effective_date' => 'date',
        'details' => 'array',
    ];
}
