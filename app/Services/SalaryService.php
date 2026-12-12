<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\EmployeeSalary;
use App\Models\WageGrade;

class SalaryService
{
    /**
     * Break a gross salary into components.
     * If the wage grade version has a verified component split, that is used;
     * otherwise the editable "auto split" settings are used and the result is marked unverified.
     */
    public static function split(float $gross, ?WageGrade $grade = null, $date = null): array
    {
        $v = $grade?->versionOn($date ?? now());
        if ($v && $v->basic) {
            $basic = (float) $v->basic;
            $hr = $v->house_rent !== null ? (float) $v->house_rent : round($basic * ((float) $v->house_rent_pct) / 100, 2);
            $med = (float) $v->medical;
            $conv = (float) $v->conveyance;
            $food = (float) $v->food;
            // a custom gross above the grade keeps the grade allowances and puts the difference into basic+house rent
            if (abs($gross - (float) $v->gross) > 0.5) {
                $pct = $v->house_rent_pct ? (float) $v->house_rent_pct : ($basic > 0 ? $hr / $basic * 100 : 50);
                $basic = round(($gross - $med - $conv - $food) / (1 + $pct / 100), 2);
                $hr = round($gross - $med - $conv - $food - $basic, 2);
            }

            return ['gross' => $gross, 'basic' => $basic, 'house_rent' => $hr, 'medical' => $med, 'conveyance' => $conv, 'food' => $food, 'verified' => (bool) $v->components_verified];
        }
        $med = (float) setting('split_medical');
        $conv = (float) setting('split_conveyance');
        $food = (float) setting('split_food');
        $pct = (float) setting('split_house_rent_pct');
        $basic = round(($gross - $med - $conv - $food) / (1 + $pct / 100), 2);
        $hr = round($gross - $med - $conv - $food - $basic, 2);

        return ['gross' => $gross, 'basic' => $basic, 'house_rent' => $hr, 'medical' => $med, 'conveyance' => $conv, 'food' => $food, 'verified' => false];
    }

    public static function assign(Employee $e, float $gross, string $date, string $source = 'grade', ?string $note = null, ?array $custom = null): EmployeeSalary
    {
        $parts = $custom ?: static::split($gross, $e->wageGrade, $date);
        unset($parts['verified']);
        $parts['gross'] = $gross;

        return EmployeeSalary::updateOrCreate(
            ['employee_id' => $e->id, 'effective_from' => $date],
            $parts + ['source' => $source, 'note' => $note, 'other' => $custom['other'] ?? 0]
        );
    }

    public static function nextCode(): string
    {
        $max = Employee::withoutGlobalScopes()->pluck('employee_code')->map(fn ($c) => (int) preg_replace('/\D/', '', $c))->max() ?? 0;

        return str_pad((string) ($max + 1), 5, '0', STR_PAD_LEFT);
    }

    /** Raise basic by an amount; house rent keeps its % of basic; other allowances unchanged. */
    public static function incrementPreview(Employee $e, float $increase, $date = null): ?array
    {
        $cur = $e->salaryOn($date ?? now());
        if (! $cur) {
            return null;
        }
        $pct = $cur->basic > 0 ? $cur->house_rent / $cur->basic : 0.5;
        $basic = round($cur->basic + $increase, 2);
        $hr = round($basic * $pct, 2);
        $gross = round($basic + $hr + $cur->medical + $cur->conveyance + $cur->food + $cur->other, 2);

        return ['gross' => $gross, 'basic' => $basic, 'house_rent' => $hr, 'medical' => (float) $cur->medical, 'conveyance' => (float) $cur->conveyance, 'food' => (float) $cur->food, 'other' => (float) $cur->other, 'old_gross' => (float) $cur->gross];
    }

    public static function applyIncrement(Employee $e, float $increase, string $date, string $source = 'increment'): ?EmployeeSalary
    {
        $p = static::incrementPreview($e, $increase, $date);
        if (! $p) {
            return null;
        }
        unset($p['old_gross']);

        return EmployeeSalary::updateOrCreate(['employee_id' => $e->id, 'effective_from' => $date], $p + ['source' => $source]);
    }
}
