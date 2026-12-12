<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;

class PurchaseOrder extends BaseModel
{
    use BelongsToCompany;

    protected $casts = [
        'date' => 'date',
        'delivery_date' => 'date',
    ];

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function requisition()
    {
        return $this->belongsTo(Requisition::class);
    }

    public function btbLc()
    {
        return $this->belongsTo(BtbLc::class);
    }

    public function lines()
    {
        return $this->hasMany(PurchaseOrderLine::class);
    }

    public function getLabelAttribute(): string
    {
        return (string) ($this->po_no ?: '#'.$this->id);
    }
}
