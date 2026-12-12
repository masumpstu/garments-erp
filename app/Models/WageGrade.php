<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;

class WageGrade extends BaseModel
{
    use BelongsToCompany;

    public function versions()
    {
        return $this->hasMany(WageGradeVersion::class);
    }

    public function employees()
    {
        return $this->hasMany(Employee::class);
    }

    /** Version effective on the given date (latest effective_from <= date). */
    public function versionOn($date): ?WageGradeVersion
    {
        return $this->versions()->where('effective_from', '<=', \Carbon\Carbon::parse($date)->toDateString())->orderByDesc('effective_from')->first();
    }

    public function currentVersion(): ?WageGradeVersion
    {
        return $this->versionOn(now());
    }
}
