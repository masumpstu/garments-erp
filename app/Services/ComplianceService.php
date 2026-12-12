<?php

namespace App\Services;

use App\Models\AttendanceDay;
use App\Models\ComplianceDocument;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Factory;
use App\Models\FireDrill;
use App\Models\LeaveApplication;
use App\Models\Line;
use App\Models\PayrollItem;
use App\Models\PayrollRun;
use App\Models\Separation;
use App\Models\Training;
use App\Models\Unit;
use App\Models\WageGrade;
use Carbon\Carbon;

/**
 * Figures a buyer's social-compliance auditor asks for, gathered for one month. Every check is
 * worked out from the records; nothing is filled in by hand, so a gap in the records shows as a gap here.
 */
class ComplianceService
{
    public static function pack(Carbon $month): array
    {
        $from = $month->copy()->startOfMonth();
        $to = $month->copy()->endOfMonth()->min(today());
        $emps = Employee::active()->with('wageGrade', 'department')->get();
        $workers = $emps->where('employee_type', 'worker');

        // workforce and age
        $ages = $emps->map(fn ($e) => $e->ageOn($to))->filter(fn ($a) => $a !== null);
        $under18 = $emps->filter(fn ($e) => ($e->ageOn($to) ?? 99) < 18);
        $noDob = $emps->filter(fn ($e) => ! $e->dob)->count();
        $byDept = $emps->groupBy(fn ($e) => $e->department ? localized_name($e->department) : __('Other'))
            ->map(fn ($g) => ['male' => $g->where('gender', 'male')->count(), 'female' => $g->where('gender', 'female')->count(), 'total' => $g->count()])->sortKeys();

        // wages against the grade in force that month
        $below = collect();
        foreach ($workers as $e) {
            $sal = $e->salaryOn($to);
            $v = $e->wageGrade?->versionOn($to);
            if ($sal && $v && (float) $sal->gross + 0.5 < (float) $v->gross) {
                $below->push(['employee' => $e, 'gross' => (float) $sal->gross, 'minimum' => (float) $v->gross, 'grade' => $e->wageGrade->name]);
            }
        }
        $grades = WageGrade::where('category', 'worker')->orderBy('sort')->get()->map(fn ($g) => ['grade' => $g, 'version' => $g->versionOn($to),
            'count' => $workers->where('wage_grade_id', $g->id)->count()]);
        $noSalary = $workers->filter(fn ($e) => ! $e->salaryOn($to))->count();
        $noGrade = $workers->filter(fn ($e) => ! $e->wageGrade?->versionOn($to))->count();

        // hours and overtime
        $days = AttendanceDay::whereBetween('date', [$from->toDateString(), $to->toDateString()])->whereIn('employee_id', $workers->pluck('id'))
            ->whereIn('status', AttendanceService::WORKED)->get(['employee_id', 'date', 'worked_minutes', 'ot_minutes', 'ot_flag', 'ot_flag_reason']);
        $dailyLimit = (float) setting('ot_daily_limit_hours', 2) * 60;
        $weekly = $days->groupBy(fn ($d) => $d->employee_id.'|'.static::weekStart($d->date)->toDateString())->map(fn ($g) => $g->sum('worked_minutes'));
        $hours = ['worker_days' => $days->count(), 'avg_hours' => $days->count() ? round($days->avg('worked_minutes') / 60, 2) : 0,
            'max_day_hours' => round(($days->max('worked_minutes') ?? 0) / 60, 2), 'ot_hours' => round($days->sum('ot_minutes') / 60, 1),
            'avg_ot' => $days->count() ? round($days->avg('ot_minutes') / 60, 2) : 0, 'days_over_daily' => $days->where('ot_minutes', '>', $dailyLimit)->count(),
            'flagged_days' => $days->where('ot_flag', true)->count(), 'flagged_workers' => $days->where('ot_flag', true)->pluck('employee_id')->unique()->count(),
            'weeks_over_60' => $weekly->filter(fn ($m) => $m > 60 * 60)->count(), 'max_week_hours' => round(($weekly->max() ?? 0) / 60, 1),
            'daily_limit' => $dailyLimit / 60, 'weekly_limit' => (float) setting('ot_weekly_limit_hours', 12)];
        $reasons = $days->where('ot_flag', true)->flatMap(fn ($d) => array_map('trim', explode(',', (string) $d->ot_flag_reason)))->filter()->countBy()->sortDesc();

        // payroll for the month and when it was paid
        $runs = PayrollRun::whereDate('month', $from->toDateString())->get();
        $items = PayrollItem::whereIn('payroll_run_id', $runs->pluck('id'))->whereIn('employee_id', $workers->pluck('id'));
        $due = static::wageDueDate($from);
        $payroll = ['runs' => $runs, 'workers' => (clone $items)->count(), 'gross' => (float) (clone $items)->sum('gross_earning'), 'ot' => (float) (clone $items)->sum('ot_amount'),
            'net' => (float) (clone $items)->sum('net_pay'), 'lowest_net' => (float) (clone $items)->min('net_pay'), 'due' => $due,
            'locked' => $runs->whereNotNull('locked_at')->min('locked_at')];

        // leave, separations, safety
        $leave = LeaveApplication::with('leaveType')->where('status', 'approved')->whereDate('from_date', '<=', $to)->whereDate('to_date', '>=', $from)->get()
            ->groupBy(fn ($l) => $l->leaveType ? localized_name($l->leaveType) : '—')->map(fn ($g) => ['count' => $g->count(), 'days' => $g->sum('days')]);
        $maternity = LeaveApplication::where('status', 'approved')->whereHas('leaveType', fn ($q) => $q->where('code', 'ML'))->whereDate('to_date', '>=', $from)->whereDate('from_date', '<=', $to)->count();
        $separations = class_exists(Separation::class) ? Separation::whereBetween('last_working_date', [$from->toDateString(), $to->toDateString()])->get()->groupBy('type')->map->count() : collect();
        $drills = FireDrill::with('factory')->whereDate('date', '>=', $to->copy()->subYear())->orderByDesc('date')->get();
        $trainings = Training::whereDate('date', '>=', $to->copy()->subYear())->orderByDesc('date')->get();
        $docs = ComplianceDocument::with('factory')->orderBy('expiry_date')->get()->map(function ($d) use ($to) {
            $d->state = ! $d->expiry_date ? 'valid' : ($d->expiry_date->lt($to) ? 'expired' : ($d->expiry_date->lte($to->copy()->addDays($d->alert_days ?: 30)) ? 'expiring' : 'valid'));

            return $d;
        });

        // the checks, each pass / fail / note
        $checks = [
            [__('No worker under 18'), $under18->isEmpty(), __(':n employees under 18', ['n' => n($under18->count())])],
            [__('Date of birth recorded for everyone'), $noDob === 0, __(':n without a date of birth', ['n' => n($noDob)])],
            [__('Every worker paid at least the grade minimum'), $noGrade ? null : ($below->isEmpty() && $noSalary === 0),
                $noGrade ? __(':n workers have no wage grade in force on :d, so their pay could not be checked', ['n' => n($noGrade), 'd' => fdate($to)])
                    : __(':n below grade, :m without a salary record', ['n' => n($below->count()), 'm' => n($noSalary)])],
            [__('Weekly hours within 60'), $hours['weeks_over_60'] === 0, __(':n worker-weeks above 60 hours', ['n' => n($hours['weeks_over_60'])])],
            [__('No OT red flags'), $hours['flagged_days'] === 0, __(':n worker-days flagged', ['n' => n($hours['flagged_days'])])],
            [__('Wages paid by the 7th working day'), $payroll['locked'] ? Carbon::parse($payroll['locked'])->lte($due->copy()->endOfDay()) : null,
                $payroll['locked'] ? __('Locked on :d, due :e', ['d' => fdate($payroll['locked']), 'e' => fdate($due)]) : __('Payroll for this month not locked yet (due :e)', ['e' => fdate($due)])],
            [__('Fire drill within the last 90 days'), $drills->isNotEmpty() && $drills->first()->date->gte($to->copy()->subDays(90)), $drills->isNotEmpty() ? __('Last drill: :d', ['d' => fdate($drills->first()->date)]) : __('No drill recorded')],
            [__('All licences and certificates valid'), $docs->where('state', 'expired')->isEmpty(), __(':n expired, :m expiring soon', ['n' => n($docs->where('state', 'expired')->count()), 'm' => n($docs->where('state', 'expiring')->count())])],
        ];

        return [
            'month' => $from, 'from' => $from, 'to' => $to, 'company' => company(), 'factories' => Factory::with('units')->get(),
            'units' => Unit::count(), 'lines' => Line::count(),
            'workforce' => ['total' => $emps->count(), 'workers' => $workers->count(), 'staff' => $emps->count() - $workers->count(),
                'male' => $emps->where('gender', 'male')->count(), 'female' => $emps->where('gender', 'female')->count(),
                'min_age' => $ages->min(), 'avg_age' => $ages->count() ? round($ages->avg(), 1) : null, 'by_dept' => $byDept],
            'under18' => $under18, 'below' => $below, 'grades' => $grades, 'hours' => $hours, 'reasons' => $reasons, 'payroll' => $payroll,
            'leave' => $leave, 'maternity' => $maternity, 'separations' => $separations, 'drills' => $drills, 'trainings' => $trainings, 'docs' => $docs, 'checks' => $checks,
        ];
    }

    /** Weeks run Saturday to Friday, as in the attendance rules. */
    public static function weekStart($date): Carbon
    {
        $d = Carbon::parse($date)->startOfDay();

        return $d->isSaturday() ? $d : $d->previous(Carbon::SATURDAY);
    }

    /** The 7th working day (Fridays and recorded holidays excluded) of the month after the wage month. */
    public static function wageDueDate(Carbon $month): Carbon
    {
        $d = $month->copy()->startOfMonth()->addMonth();
        $hol = \App\Models\Holiday::whereBetween('date', [$d->toDateString(), $d->copy()->addDays(20)->toDateString()])->pluck('date')->map(fn ($x) => Carbon::parse($x)->toDateString())->all();
        $n = 0;
        while (true) {
            if (! $d->isFriday() && ! in_array($d->toDateString(), $hol)) {
                $n++;
                if ($n === 7) {
                    return $d;
                }
            }
            $d->addDay();
        }
    }
}
