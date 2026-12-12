<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;

class LeaveType extends BaseModel
{
    use BelongsToCompany;

    protected $casts = [
        'is_paid' => 'boolean',
        'is_earned' => 'boolean',
        'encashable' => 'boolean',
    ];
}
