<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** High-volume rows that are not audited one by one. */
abstract class PlainModel extends Model
{
    protected $guarded = ['id'];

    public array $scopeColumns = [];

    /** Store "date" casts as plain Y-m-d (same as BaseModel), so unique keys and comparisons match on MySQL and SQLite. */
    public function setAttribute($key, $value)
    {
        parent::setAttribute($key, $value);
        if ($value !== null && ($this->casts[$key] ?? null) === 'date' && is_string($this->attributes[$key] ?? null)) {
            $this->attributes[$key] = substr($this->attributes[$key], 0, 10);
        }

        return $this;
    }

    public function getLabelAttribute(): string
    {
        return (string) ($this->attributes['name'] ?? $this->attributes['title'] ?? ('#'.$this->getKey()));
    }
}
