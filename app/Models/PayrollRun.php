<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;

class PayrollRun extends BaseModel
{
    use BelongsToCompany;

    protected $casts = [
        'month' => 'date',
        'locked_at' => 'datetime',
    ];

    public function factory()
    {
        return $this->belongsTo(Factory::class);
    }

    public function unit()
    {
        return $this->belongsTo(Unit::class);
    }

    public function items()
    {
        return $this->hasMany(PayrollItem::class);
    }

    public function isLocked(): bool
    {
        return $this->status === 'locked';
    }

    public function getLabelAttribute(): string
    {
        return $this->month->format('F Y');
    }
}
