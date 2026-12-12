<?php

namespace App\Models;

use App\Models\Concerns\ScopedThroughEmployee;

class IncrementItem extends BaseModel
{
    use ScopedThroughEmployee;

    public function run()
    {
        return $this->belongsTo(IncrementRun::class, 'increment_run_id');
    }
}
