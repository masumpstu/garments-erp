<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;

class ComplianceDocument extends BaseModel
{
    use BelongsToCompany;

    protected $casts = [
        'issue_date' => 'date',
        'expiry_date' => 'date',
    ];

    public function factory()
    {
        return $this->belongsTo(Factory::class);
    }
}
