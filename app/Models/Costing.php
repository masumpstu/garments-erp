<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;

class Costing extends BaseModel
{
    use BelongsToCompany;

    protected $casts = [
        'fabrics' => 'array',
        'trims' => 'array',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }
}
