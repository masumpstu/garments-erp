<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;

class Grn extends BaseModel
{
    use BelongsToCompany;

    protected $casts = [
        'date' => 'date',
    ];

    public function purchaseOrder()
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function lines()
    {
        return $this->hasMany(GrnLine::class);
    }

    public function getLabelAttribute(): string
    {
        return (string) ($this->grn_no ?: '#'.$this->id);
    }
}
