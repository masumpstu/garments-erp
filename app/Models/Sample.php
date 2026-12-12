<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;

class Sample extends BaseModel
{
    use BelongsToCompany;

    protected $casts = [
        'sent_date' => 'date',
        'feedback_date' => 'date',
    ];

    public function style()
    {
        return $this->belongsTo(Style::class);
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }
}
