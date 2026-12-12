<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;

class CommercialInvoice extends BaseModel
{
    use BelongsToCompany;

    protected $casts = [
        'date' => 'date',
    ];

    public function buyer()
    {
        return $this->belongsTo(Buyer::class);
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function exportLc()
    {
        return $this->belongsTo(ExportLc::class);
    }

    public function getLabelAttribute(): string
    {
        return (string) ($this->invoice_no ?: '#'.$this->id);
    }
}
