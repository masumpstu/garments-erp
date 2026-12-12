<?php

namespace App\Models;

class EmployeeDocument extends BaseModel
{
    protected $casts = [
        'expiry_date' => 'date',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }
}
