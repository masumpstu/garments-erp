<?php

namespace App\Services;

use App\Models\AttendanceDay;
use App\Models\Employee;
use App\Models\Holiday;
use App\Models\LeaveApplication;
use App\Models\OtApproval;
use App\Models\RawPunch;
use App\Models\Roster;
use App\Models\Shift;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Turns raw device punches into one attendance row per employee per day.
 *
 * OT is the real clock time worked after the shift end (or the whole duty on a
 * weekly/festival holiday when that setting is on). It is never capped or
 * trimmed: going over the daily/weekly limit, or working OT without
 * pre-approval, only sets a red flag with the reason.
 */
class AttendanceService
{
    public const STATUSES = ['present', 'late', 'half_day', 'absent', 'leave', 'weekend', 'holiday', 'weekend_work', 'holiday_work'];

    public const WORKED = ['present', 'late', 'half_day', 'weekend_work', 'holiday_work'];

    protected int $cid;

    protected Collection $shifts;

    protected ?Shift $defaultShift;

    public function __construct(?int $companyId = null)
    {
        $this->cid = $companyId ?? (int) company_id();
        $this->shifts = Shift::withoutGlobalScopes()->where('company_id', $this->cid)->get()->keyBy('id');
        $this->defaultShift = $this->shifts->firstWhere('is_night', false) ?? $this->shifts->first();
    }

    /** Process a date range; returns number of rows written. Manually corrected days are left alone. */
    public function process($from, $to = null, ?array $employeeIds = null): int
    {
        $from = Carbon::parse($from)->startOfDay();
        $to = Carbon::parse($to ?? $from)->startOfDay();
        if ($to->gt(today())) {
            $to = today();
        }
        if ($from->gt($to)) {
            return 0;
        }

        $empQ = Employee::withoutGlobalScopes()->where('company_id', $this->cid)
            ->where('joining_date', '<=', $to->toDateString())
            ->where(fn ($q) => $q->whereNull('separated_at')->orWhere('separated_at', '>=', $from->toDateString()));
        if ($employeeIds) {
            $empQ->whereIn('id', $employeeIds);
        }
        $employees = $empQ->get(['id', 'line_id', 'department_id', 'shift_id', 'joining_date', 'separated_at']);
        if ($employees->isEmpty()) {
            return 0;
        }
        $ids = $employees->pluck('id')->all();

        // look-ups for the whole range
        $punches = RawPunch::withoutGlobalScopes()->whereIn('employee_id', $ids)
            ->whereBetween('punch_time', [$from->copy()->subHours(6), $to->copy()->addDays(2)])
            ->orderBy('punch_time')->get(['employee_id', 'punch_time'])->groupBy('employee_id');
        $holidays = Holiday::withoutGlobalScopes()->where('company_id', $this->cid)
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])->get()->keyBy(fn ($h) => $h->date instanceof Carbon ? $h->date->toDateString() : substr((string) $h->date, 0, 10));
        $leaves = LeaveApplication::withoutGlobalScopes()->whereIn('employee_id', $ids)->where('status', 'approved')
            ->where('from_date', '<=', $to->toDateString())->where('to_date', '>=', $from->toDateString())->get()->groupBy('employee_id');
        $rosters = Roster::withoutGlobalScopes()->where('company_id', $this->cid)
            ->where('from_date', '<=', $to->toDateString())->where('to_date', '>=', $from->toDateString())->get();
        $approvals = OtApproval::withoutGlobalScopes()->where('company_id', $this->cid)->where('status', 'approved')
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])->get()
            ->groupBy(fn ($a) => Carbon::parse($a->date)->toDateString());
        $manual = AttendanceDay::withoutGlobalScopes()->whereIn('employee_id', $ids)->where('manual', true)
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])->get(['employee_id', 'date'])
            ->map(fn ($d) => $d->employee_id.'|'.$d->date->toDateString())->flip();

        $weekend = array_map('intval', array_filter(explode(',', (string) setting('weekend_days', '5')), 'strlen'));
        $requireApproval = (bool) setting('ot_requires_approval');
        $dailyLimit = (float) setting('ot_daily_limit_hours', 2) * 60;
        $weeklyLimit = (float) setting('ot_weekly_limit_hours', 12) * 60;
        $minOt = (int) setting('ot_min_minutes', 0);
        $weekendAsOt = (bool) setting('weekend_work_as_ot');
        $nightAfter = (string) setting('night_allowance_after', '22:00');

        $rows = [];
        $now = now();
        foreach (CarbonPeriod::create($from, $to) as $day) {
            $date = $day->toDateString();
            $hol = $holidays[$date] ?? null;
            $isSwap = $hol && $hol->type === 'weekend_swap';
            $isHoliday = $hol && ! $isSwap;
            $isWeekend = ! $isSwap && in_array((int) $day->dayOfWeek, $weekend, true);

            foreach ($employees as $e) {
                if ($e->joining_date->gt($day) || ($e->separated_at && $e->separated_at->lt($day))) {
                    continue;
                }
                if (isset($manual[$e->id.'|'.$date])) {
                    continue;
                }
                $shift = $this->shiftFor($e, $day, $rosters);
                [$start, $end] = $this->window($shift, $day);
                $list = ($punches[$e->id] ?? collect())->filter(fn ($p) => $p->punch_time->gte($start->copy()->subHours(3)) && $p->punch_time->lt($start->copy()->addHours(21)));
                $in = $list->first()?->punch_time;
                $out = $list->count() > 1 ? $list->last()->punch_time : null;
                if ($out && $in && $out->diffInMinutes($in, true) < 5) {
                    $out = null;
                }
                $onLeave = ($leaves[$e->id] ?? collect())->first(fn ($l) => $l->from_date->lte($day) && $l->to_date->gte($day));

                if (! $in && ! $onLeave && $day->isToday() && ! $isHoliday && ! $isWeekend) {
                    continue; // today's absence is decided once the day is over
                }
                $r = $this->evaluate($shift, $day, $in, $out, $isHoliday, $isWeekend, (bool) $onLeave, $weekendAsOt, $minOt, $nightAfter);

                // OT red flags (time is kept as worked, only flagged)
                $reasons = [];
                if ($r['ot_minutes'] > 0) {
                    if ($r['ot_minutes'] > $dailyLimit) {
                        $reasons[] = 'daily>'.round($dailyLimit / 60, 1).'h';
                    }
                    if ($requireApproval) {
                        $ap = ($approvals[$date] ?? collect())->first(fn ($a) => $a->employee_id == $e->id || ($a->line_id && $a->line_id == $e->line_id) || ($a->department_id && ! $a->line_id && ! $a->employee_id && $a->department_id == $e->department_id));
                        if (! $ap) {
                            $reasons[] = 'no pre-approval';
                        } elseif ($r['ot_minutes'] > (float) $ap->max_hours * 60) {
                            $reasons[] = 'over approved '.(float) $ap->max_hours.'h';
                        }
                    }
                }
                $rows[] = [
                    'company_id' => $this->cid, 'employee_id' => $e->id, 'date' => $date, 'shift_id' => $shift?->id,
                    'in_time' => $in?->toDateTimeString(), 'out_time' => $out?->toDateTimeString(),
                    'status' => $r['status'], 'late_minutes' => $r['late'], 'early_minutes' => $r['early'],
                    'worked_minutes' => $r['worked'], 'ot_minutes' => $r['ot_minutes'],
                    'ot_flag' => $reasons ? 1 : 0, 'ot_flag_reason' => $reasons ? implode(', ', $reasons) : null,
                    'is_night' => $r['night'] ? 1 : 0, 'manual' => 0,
                    'remarks' => $r['remarks'], 'created_at' => $now, 'updated_at' => $now,
                ];
            }
        }

        if ($to->isToday()) {
            AttendanceDay::withoutGlobalScopes()->whereIn('employee_id', $ids)->whereDate('date', $to)->where('status', 'absent')->where('manual', false)->delete();
        }
        foreach (array_chunk($rows, 500) as $chunk) {
            AttendanceDay::upsert($chunk, ['employee_id', 'date'], [
                'shift_id', 'in_time', 'out_time', 'status', 'late_minutes', 'early_minutes', 'worked_minutes',
                'ot_minutes', 'ot_flag', 'ot_flag_reason', 'is_night', 'manual', 'remarks', 'updated_at',
            ]);
        }
        $this->flagWeekly($ids, $from, $to, $weeklyLimit);
        RawPunch::withoutGlobalScopes()->whereIn('employee_id', $ids)->whereBetween('punch_time', [$from, $to->copy()->endOfDay()])->update(['processed' => true]);

        return count($rows);
    }

    /** Shift for a day: an employee roster wins over a line roster, then the employee's own shift, then the default. */
    public function shiftFor($e, Carbon $day, ?Collection $rosters = null): ?Shift
    {
        $rosters ??= Roster::withoutGlobalScopes()->where('company_id', $this->cid)->whereDate('from_date', '<=', $day)->whereDate('to_date', '>=', $day)->get();
        $covers = fn ($r) => Carbon::parse($r->from_date)->lte($day) && Carbon::parse($r->to_date)->gte($day);
        $r = $rosters->first(fn ($r) => $r->employee_id == $e->id && $covers($r))
            ?? ($e->line_id ? $rosters->first(fn ($r) => ! $r->employee_id && $r->line_id == $e->line_id && $covers($r)) : null);

        return $this->shifts[$r?->shift_id ?? $e->shift_id ?? 0] ?? $this->defaultShift;
    }

    /** Start and end of a shift on a day (night shifts end the next morning). */
    public function window(?Shift $shift, Carbon $day): array
    {
        $s = $day->copy()->setTimeFromTimeString($shift?->start_time ?? '08:00:00');
        $e = $day->copy()->setTimeFromTimeString($shift?->end_time ?? '17:00:00');
        if ($e->lte($s)) {
            $e->addDay();
        }

        return [$s, $e];
    }

    /**
     * Status, late/early, worked time and OT for one day.
     * Pure calculation, shared by processing and approved manual corrections.
     */
    public function evaluate(?Shift $shift, Carbon $day, ?Carbon $in, ?Carbon $out, bool $isHoliday, bool $isWeekend, bool $onLeave, bool $weekendAsOt = true, int $minOt = 0, string $nightAfter = '22:00'): array
    {
        [$start, $end] = $this->window($shift, $day);
        $res = ['status' => 'absent', 'late' => 0, 'early' => 0, 'worked' => 0, 'ot_minutes' => 0, 'night' => false, 'remarks' => null];
        $break = (int) ($shift?->break_minutes ?? 60);

        if (! $in) {
            $res['status'] = $onLeave ? 'leave' : ($isHoliday ? 'holiday' : ($isWeekend ? 'weekend' : 'absent'));

            return $res;
        }
        if ($onLeave) {
            $res['status'] = 'leave';
            $res['remarks'] = 'Punch found on an approved leave day';

            return $res;
        }
        $gross = $out ? (int) $in->diffInMinutes($out, true) : 0;
        $worked = $gross > 300 ? $gross - $break : $gross; // break is deducted only from a full day
        $res['worked'] = max(0, $worked);
        if (! $out) {
            $res['remarks'] = 'Out punch missing';
        }
        if ($out) {
            $res['night'] = (bool) $shift?->is_night || $out->gte($day->copy()->setTimeFromTimeString($nightAfter));
        }

        if ($isHoliday || $isWeekend) {
            $res['status'] = $isHoliday ? 'holiday_work' : 'weekend_work';
            $res['ot_minutes'] = $weekendAsOt ? $res['worked'] : 0;
        } else {
            $grace = (int) ($shift?->grace_minutes ?? setting('late_grace_minutes', 10));
            $late = (int) max(0, $start->diffInMinutes($in, false));
            $res['late'] = $late > $grace ? $late : 0;
            if ($out) {
                $early = (int) max(0, $out->diffInMinutes($end, false));
                $res['early'] = $early > (int) ($shift?->early_out_grace ?? 0) ? $early : 0;
                $res['ot_minutes'] = (int) max(0, $end->diffInMinutes($out, false));
            }
            $half = (float) ($shift?->half_day_hours ?? 4) * 60;
            $res['status'] = $out && $res['worked'] < $half ? 'half_day' : ($res['late'] ? 'late' : 'present');
        }
        if ($res['ot_minutes'] > 0 && $res['ot_minutes'] < $minOt) {
            $res['remarks'] = trim(($res['remarks'] ?? '').' OT '.$res['ot_minutes'].'m below minimum '.$minOt.'m');
            $res['ot_minutes'] = 0;
        }

        return $res;
    }

    /** Flag every day of a week (Sat–Fri) on which the running weekly OT goes over the limit. */
    protected function flagWeekly(array $ids, Carbon $from, Carbon $to, float $limit): void
    {
        $wStart = $from->copy()->startOfWeek(Carbon::SATURDAY);
        $wEnd = $to->copy()->endOfWeek(Carbon::FRIDAY);
        $days = AttendanceDay::withoutGlobalScopes()->whereIn('employee_id', $ids)
            ->whereBetween('date', [$wStart->toDateString(), $wEnd->toDateString()])
            ->where('ot_minutes', '>', 0)->orderBy('date')->get(['id', 'employee_id', 'date', 'ot_minutes', 'ot_flag', 'ot_flag_reason']);
        $tag = 'weekly>'.round($limit / 60, 1).'h';
        foreach ($days->groupBy(fn ($d) => $d->employee_id.'|'.$d->date->copy()->startOfWeek(Carbon::SATURDAY)->toDateString()) as $week) {
            $run = 0;
            foreach ($week as $d) {
                $run += $d->ot_minutes;
                if ($run > $limit && ! str_contains((string) $d->ot_flag_reason, 'weekly')) {
                    DB::table('attendance_days')->where('id', $d->id)->update([
                        'ot_flag' => true, 'ot_flag_reason' => trim(($d->ot_flag_reason ? $d->ot_flag_reason.', ' : '').$tag),
                    ]);
                }
            }
        }
    }

    /** Link punches to employees by punch card number or employee code. */
    public static function storePunches(int $companyId, iterable $records, ?int $deviceId = null, string $source = 'device'): array
    {
        $map = Employee::withoutGlobalScopes()->where('company_id', $companyId)->get(['id', 'punch_card_no', 'employee_code']);
        $byCard = $map->filter(fn ($e) => $e->punch_card_no)->keyBy('punch_card_no');
        $byCode = $map->keyBy('employee_code');
        $ok = 0;
        $dup = 0;
        $unknown = [];
        $dates = [];
        $now = now();
        $batch = [];
        foreach ($records as $rec) {
            $card = trim((string) ($rec['card_no'] ?? ''));
            try {
                $t = Carbon::parse($rec['time']);
            } catch (\Throwable) {
                continue;
            }
            if ($card === '') {
                continue;
            }
            $emp = $byCard[$card] ?? $byCode[$card] ?? null;
            if (! $emp) {
                $unknown[$card] = true;
            }
            $batch[] = ['company_id' => $companyId, 'employee_id' => $emp?->id, 'card_no' => $card, 'punch_time' => $t->toDateTimeString(),
                'device_id' => $deviceId, 'source' => $source, 'direction' => $rec['direction'] ?? null, 'processed' => false, 'created_at' => $now, 'updated_at' => $now];
            $dates[$t->toDateString()] = true;
        }
        foreach (array_chunk($batch, 500) as $chunk) {
            $n = DB::table('raw_punches')->insertOrIgnore($chunk);
            $ok += $n;
            $dup += count($chunk) - $n;
        }

        return ['saved' => $ok, 'duplicates' => $dup, 'unknown_cards' => array_keys($unknown), 'dates' => array_keys($dates)];
    }
}
