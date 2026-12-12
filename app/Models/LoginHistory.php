<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LoginHistory extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected $casts = ['created_at' => 'datetime', 'success' => 'boolean'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
