<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;

class AttendanceDevice extends BaseModel
{
    use BelongsToCompany;

    protected $casts = [
        'last_push_at' => 'datetime',
    ];
}
