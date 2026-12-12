<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;

class Agent extends BaseModel
{
    use BelongsToCompany;
}
