<?php

namespace App\Models;

class LoanRepayment extends BaseModel
{
    protected $casts = [
        'month' => 'date',
    ];

    public function loan()
    {
        return $this->belongsTo(Loan::class);
    }
}
