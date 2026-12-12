<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\ScopedThroughEmployee;

class RawPunch extends BaseModel
{
    use BelongsToCompany, ScopedThroughEmployee;

    protected $casts = [
        'punch_time' => 'datetime',
        'processed' => 'boolean',
    ];

    public function device()
    {
        return $this->belongsTo(AttendanceDevice::class);
    }
}
