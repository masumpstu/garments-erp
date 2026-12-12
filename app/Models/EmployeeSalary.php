<?php

namespace App\Models;

class EmployeeSalary extends BaseModel
{
    protected $casts = [
        'effective_from' => 'date',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }
}
