<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected $casts = ['created_at' => 'datetime'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function oldArray(): array
    {
        return json_decode($this->old_values ?? '[]', true) ?: [];
    }

    public function newArray(): array
    {
        return json_decode($this->new_values ?? '[]', true) ?: [];
    }
}
