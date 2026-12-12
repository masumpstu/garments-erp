<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;

class Holiday extends BaseModel
{
    use BelongsToCompany;

    protected $casts = [
        'date' => 'date',
    ];
}
