<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;

class OtApproval extends BaseModel
{
    use BelongsToCompany;

    protected $casts = [
        'date' => 'date',
    ];

    public function line()
    {
        return $this->belongsTo(Line::class);
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }
}
