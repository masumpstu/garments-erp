<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

/**
 * Records that belong to an employee are visible only when the employee is
 * visible to the user (factory / unit restriction).
 */
trait ScopedThroughEmployee
{
    public static function bootScopedThroughEmployee(): void
    {
        static::addGlobalScope('employee_scope', function (Builder $q) {
            $u = auth()->user();
            if ($u && ($u->factory_id || $u->unit_id)) {
                $q->whereHas('employee');
            }
        });
    }

    public function employee()
    {
        return $this->belongsTo(\App\Models\Employee::class);
    }
}
