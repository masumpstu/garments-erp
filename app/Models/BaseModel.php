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

    /** Store "date" casts as plain Y-m-d so date comparisons work the same on MySQL and SQLite. */
    public function setAttribute($key, $value)
    {
        parent::setAttribute($key, $value);
        if ($value !== null && ($this->casts[$key] ?? null) === 'date' && is_string($this->attributes[$key] ?? null)) {
            $this->attributes[$key] = substr($this->attributes[$key], 0, 10);
        }

        return $this;
    }

    /** Display name in dropdowns. */
    public function getLabelAttribute(): string
    {
        $bn = app()->getLocale() === 'bn' && ! empty($this->attributes['name_bn'] ?? null);

        return (string) ($bn ? $this->attributes['name_bn'] : ($this->attributes['name'] ?? $this->attributes['title'] ?? ('#'.$this->getKey())));
    }
}
