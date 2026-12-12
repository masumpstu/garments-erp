<?php

namespace App\Services;

use App\Models\AttendanceDay;
use App\Models\Employee;
use App\Models\LeaveApplication;
use App\Models\LeaveEncashment;
use App\Models\LeaveType;
use Carbon\Carbon;

class LeaveService
{
    public const WORK_STATUSES = ['present', 'late', 'half_day'];

    /** Working days used for earned-leave accrual between two dates (attendance first, estimate before it). */
    public static function workedDays(Employee $e, Carbon $from, Carbon $to): float
    {
        if ($to->lt($from)) {
            return 0;
        }
        $first = AttendanceDay::withoutGlobalScopes()->where('employee_id', $e->id)->min('date');
        $days = 0;
        if ($first) {
            $firstC = Carbon::parse($first)->max($from);
            $days += AttendanceDay::withoutGlobalScopes()->where('employee_id', $e->id)
                ->whereBetween('date', [$firstC->toDateString(), $to->toDateString()])
                ->whereIn('status', self::WORK_STATUSES)->count();
            $estimateTo = $firstC->copy()->subDay()->min($to);
        } else {
            $estimateTo = $to;
        }
        if ($estimateTo->gte($from)) {
            // before attendance data exists in the system: assume 6 working days a week
            $days += floor(($from->diffInDays($estimateTo) + 1) * 6 / 7);
        }

        return $days;
    }

    public static function balance(Employee $e, LeaveType $t, ?int $year = null, $asOf = null): array
    {
        $year ??= (int) now()->year;
        $asOf = Carbon::parse($asOf ?? now())->min(Carbon::create($year, 12, 31));
        $start = Carbon::create($year, 1, 1)->max($e->joining_date);
        $usedQ = LeaveApplication::withoutGlobalScopes()->where('employee_id', $e->id)->where('leave_type_id', $t->id)->where('status', 'approved');

        if ($t->is_earned) {
            $worked = static::workedDays($e, $e->joining_date->copy(), $asOf);
            $earned = $t->earn_per_days ? floor($worked / $t->earn_per_days) : 0;
            $used = (float) (clone $usedQ)->sum('days');
            $encashed = (float) LeaveEncashment::withoutGlobalScopes()->where('employee_id', $e->id)->where('status', '!=', 'rejected')->sum('days');
            $bal = $earned - $used - $encashed;
            if ($t->max_accumulate) {
                $bal = min($bal, (float) $t->max_accumulate);
            }

            return ['entitled' => $earned, 'used' => $used + $encashed, 'balance' => max(0, $bal), 'eligible' => $e->joining_date->diffInDays($asOf) >= $t->min_service_days];
        }
        $entitled = (float) $t->days_per_year;
        if ($t->code !== 'ML' && $start->year === $year && $e->joining_date->year === $year) {
            $entitled = round($entitled * ($start->diffInDays(Carbon::create($year, 12, 31)) + 1) / (Carbon::create($year, 12, 31)->isLeapYear() ? 366 : 365));
        }
        $used = (float) (clone $usedQ)->whereYear('from_date', $year)->sum('days');

        return ['entitled' => $entitled, 'used' => $used, 'balance' => max(0, $entitled - $used), 'eligible' => $e->joining_date->diffInDays($asOf) >= $t->min_service_days && (! $t->gender || $t->gender === $e->gender)];
    }

    public static function earnedBalance(Employee $e, $asOf = null): float
    {
        $t = LeaveType::withoutGlobalScopes()->where('company_id', $e->company_id)->where('is_earned', true)->first();

        return $t ? static::balance($e, $t, Carbon::parse($asOf ?? now())->year, $asOf)['balance'] : 0;
    }
}
