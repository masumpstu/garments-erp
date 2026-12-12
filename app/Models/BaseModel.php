<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

abstract class BaseModel extends Model
{
    use Auditable;

    protected $guarded = ['id'];

    /** Columns used by BelongsToCompany for factory/unit restriction. */
    public array $scopeColumns = [];

    /** Display name in dropdowns. */
    public function getLabelAttribute(): string
    {
        $bn = app()->getLocale() === 'bn' && ! empty($this->attributes['name_bn'] ?? null);

        return (string) ($bn ? $this->attributes['name_bn'] : ($this->attributes['name'] ?? $this->attributes['title'] ?? ('#'.$this->getKey())));
    }
}
