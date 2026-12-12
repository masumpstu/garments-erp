<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;

class Voucher extends BaseModel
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
        return $this->hasMany(VoucherLine::class);
    }

    public function getLabelAttribute(): string
    {
        return (string) ($this->voucher_no ?: '#'.$this->id);
    }
}
