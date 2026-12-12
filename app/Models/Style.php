<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;

class Style extends BaseModel
{
    use BelongsToCompany;

    public function buyer()
    {
        return $this->belongsTo(Buyer::class);
    }

    public function brand()
    {
        return $this->belongsTo(Brand::class);
    }

    public function season()
    {
        return $this->belongsTo(Season::class);
    }

    public function agent()
    {
        return $this->belongsTo(Agent::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function operations()
    {
        return $this->hasMany(Operation::class);
    }

    public function getLabelAttribute(): string
    {
        return $this->style_no.($this->description ? ' - '.$this->description : '');
    }
}
