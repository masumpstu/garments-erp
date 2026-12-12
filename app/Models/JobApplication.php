<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;

class JobApplication extends BaseModel
{
    use BelongsToCompany;

    protected $casts = [
        'dob' => 'date',
        'applied_at' => 'date',
        'interview_date' => 'date',
        'expected_joining' => 'date',
    ];

    public function designation()
    {
        return $this->belongsTo(Designation::class);
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function wageGrade()
    {
        return $this->belongsTo(WageGrade::class);
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }
}
