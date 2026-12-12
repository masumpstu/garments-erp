<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;

class Roster extends BaseModel
{
    use BelongsToCompany;

    protected $casts = [
        'from_date' => 'date',
        'to_date' => 'date',
    ];

    public function shift()
    {
        return $this->belongsTo(Shift::class);
    }

    public function line()
    {
        return $this->belongsTo(Line::class);
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }
}
