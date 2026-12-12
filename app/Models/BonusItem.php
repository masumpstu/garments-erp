<?php

namespace App\Models;

use App\Models\Concerns\ScopedThroughEmployee;

class BonusItem extends BaseModel
{
    use ScopedThroughEmployee;

    public function run()
    {
        return $this->belongsTo(BonusRun::class, 'bonus_run_id');
    }
}
