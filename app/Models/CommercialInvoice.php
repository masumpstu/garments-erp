<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;

class CommercialInvoice extends BaseModel
{
    use BelongsToCompany;

    protected $casts = [
        'date' => 'date',
    ];

    protected static function booted(): void
    {
        static::saving(function ($m) {
            if ((float) $m->quantity > 0 && (float) $m->unit_price > 0) {
                $m->amount = round($m->quantity * $m->unit_price, 2);
            }
        });
        static::saved(fn ($m) => \App\Services\AccountingService::postInvoice($m));
        static::deleted(fn ($m) => \App\Services\AccountingService::unpost($m->company_id, 'invoice', $m->id));
    }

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
