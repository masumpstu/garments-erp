<?php

namespace App\Models\Concerns;

use App\Models\Company;
use Illuminate\Database\Eloquent\Builder;

/**
 * Limits every query to the current company, and — where the table has them —
 * to the factory / unit the logged-in user is restricted to.
 */
trait BelongsToCompany
{
    public static function bootBelongsToCompany(): void
    {
        static::addGlobalScope('company', function (Builder $q) {
            $user = auth()->user();
            if (! $user) {
                return;
            }
            $model = $q->getModel();
            $table = $model->getTable();
            $q->where($table.'.company_id', company_id());
            if ($user->factory_id && in_array('factory_id', $model->scopeColumns ?? [], true)) {
                $q->where(fn ($w) => $w->where($table.'.factory_id', $user->factory_id)->orWhereNull($table.'.factory_id'));
            }
            if ($user->unit_id && in_array('unit_id', $model->scopeColumns ?? [], true)) {
                $q->where(fn ($w) => $w->where($table.'.unit_id', $user->unit_id)->orWhereNull($table.'.unit_id'));
            }
        });

        static::creating(function ($m) {
            if (empty($m->company_id)) {
                $m->company_id = company_id();
            }
        });
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }
}
