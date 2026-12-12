<?php

namespace App\Models;

class WageGradeVersion extends BaseModel
{
    protected $casts = [
        'effective_from' => 'date',
        'components_verified' => 'boolean',
    ];

    public function wageGrade()
    {
        return $this->belongsTo(WageGrade::class);
    }
}
