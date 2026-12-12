<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;

class StockIssue extends BaseModel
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
        return $this->hasMany(StockIssueLine::class);
    }

    public function getLabelAttribute(): string
    {
        return (string) ($this->issue_no ?: '#'.$this->id);
    }
}
