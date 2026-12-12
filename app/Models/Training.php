<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;

class Training extends BaseModel
{
    use BelongsToCompany;

    protected $casts = [
        'date' => 'date',
    ];
}
