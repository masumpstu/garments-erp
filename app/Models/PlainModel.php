<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** High-volume rows that are not audited one by one. */
abstract class PlainModel extends Model
{
    protected $guarded = ['id'];

    public array $scopeColumns = [];

    public function getLabelAttribute(): string
    {
        return (string) ($this->attributes['name'] ?? $this->attributes['title'] ?? ('#'.$this->getKey()));
    }
}
