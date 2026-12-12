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

    public function balance(): float
    {
        return max(0, round((float) $this->amount - (float) $this->paid_amount, 2));
    }
}
