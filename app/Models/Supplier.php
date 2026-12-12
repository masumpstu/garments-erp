<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;

class Supplier extends BaseModel
{
    use BelongsToCompany;
}
