<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;

class Operation extends BaseModel
{
    use BelongsToCompany;

    public function style()
    {
        return $this->belongsTo(Style::class);
    }
}
