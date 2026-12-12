<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\ScopedThroughEmployee;

class AttendanceCorrection extends BaseModel
{
    use BelongsToCompany, ScopedThroughEmployee;

    protected $casts = [
        'date' => 'date',
        'new_in' => 'datetime',
        'new_out' => 'datetime',
        'old_values' => 'array',
        'approved_at' => 'datetime',
    ];
}
