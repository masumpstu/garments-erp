<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\ScopedThroughEmployee;

class Separation extends BaseModel
{
    use BelongsToCompany, ScopedThroughEmployee;

    protected $casts = [
        'notice_date' => 'date',
        'last_working_date' => 'date',
        'settlement' => 'array',
    ];
}
