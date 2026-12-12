<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\ScopedThroughEmployee;

class Loan extends BaseModel
{
    use BelongsToCompany, ScopedThroughEmployee;

    protected $casts = [
        'start_month' => 'date',
    ];

    public function repayments()
    {
        return $this->hasMany(LoanRepayment::class);
    }
}
