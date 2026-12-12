<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;

class Shift extends BaseModel
{
    use BelongsToCompany;

    protected $casts = [
        'is_night' => 'boolean',
    ];
}
