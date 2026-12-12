<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;

class Requisition extends BaseModel
{
    use BelongsToCompany;

    protected $casts = [
        'date' => 'date',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function lines()
    {
        return $this->hasMany(RequisitionLine::class);
    }

    public function getLabelAttribute(): string
    {
        return (string) ($this->req_no ?: '#'.$this->id);
    }
}
