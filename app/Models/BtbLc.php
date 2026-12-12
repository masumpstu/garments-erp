<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;

class BtbLc extends BaseModel
{
    use BelongsToCompany;

    protected $casts = [
        'open_date' => 'date',
        'expiry_date' => 'date',
    ];

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function exportLc()
    {
        return $this->belongsTo(ExportLc::class);
    }

    public function getLabelAttribute(): string
    {
        return (string) ($this->lc_no ?: '#'.$this->id);
    }
}
