<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;

class TnaTemplate extends BaseModel
{
    use BelongsToCompany;

    protected $casts = [
        'tasks' => 'array',
    ];
}
