<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;

class FireDrill extends BaseModel
{
    use BelongsToCompany;

    protected $casts = [
        'date' => 'date',
    ];

    public function factory()
    {
        return $this->belongsTo(Factory::class);
    }
}
