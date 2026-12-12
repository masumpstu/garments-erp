<?php

namespace App\Models;

use App\Models\Concerns\ScopedThroughEmployee;

class PayrollItem extends BaseModel
{
    use ScopedThroughEmployee;

    protected $casts = [
        'breakdown' => 'array',
    ];

    public function run()
    {
        return $this->belongsTo(PayrollRun::class, 'payroll_run_id');
    }
}
