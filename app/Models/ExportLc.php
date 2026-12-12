<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;

class ExportLc extends BaseModel
{
    use BelongsToCompany;

    protected $casts = [
        'issue_date' => 'date',
        'expiry_date' => 'date',
        'last_shipment_date' => 'date',
    ];

    public function buyer()
    {
        return $this->belongsTo(Buyer::class);
    }

    public function getLabelAttribute(): string
    {
        return (string) ($this->lc_no ?: '#'.$this->id);
    }
}
