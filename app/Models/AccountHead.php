<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;

class AccountHead extends BaseModel
{
    use BelongsToCompany;

    public function parent()
    {
        return $this->belongsTo(AccountHead::class, 'parent_id');
    }

    public function lines()
    {
        return $this->hasMany(VoucherLine::class);
    }

    public function getLabelAttribute(): string
    {
        return $this->code.' - '.$this->name;
    }
}
