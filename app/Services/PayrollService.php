<?php

namespace App\Services;

use App\Models\AttendanceDay;
use App\Models\Employee;
use App\Models\Loan;
use App\Models\LoanRepayment;
use App\Models\PayrollAdjustment;
use App\Models\PayrollItem;
use App\Models\PayrollRun;
use App\Models\PieceWork;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Monthly salary calculation for one employee.
 *
 *  OT amount  = (Basic ÷ OT divisor) × OT multiplier × OT hours   (defaults 208 and 2; editable in Settings)
 *               House rent, medical, conveyance and food are NOT part of the OT rate.
 *               OT hours are the real recorded hours — never capped.
 *  Piece rate = sum of piece work; if it is below the time-rate wage for the days
 *               present, the difference is paid as "top-up" (minimum wage guarantee).
 *  The salary structure is the one effective in that month (history kept), so old
 *  months always recalculate with their own wage structure.
 */
class PayrollService
{
    public function __construct(protected PayrollRun $run) {}

    public static function employeesFor(PayrollRun $run)
    {
        $start = $run->month->copy()->startOfMonth();
        $end = $start->copy()->endOfMonth();
        $q = Employee::withoutGlobalScopes()->where('company_id', $run->company_id)
            ->where('joining_date', '<=', $end->toDateString())
            // people who left are paid through the final settlement, not the monthly sheet
            ->where(fn ($w) => $w->whereNull('separated_at')->orWhere('separated_at', '>', $end->toDateString()))
            ->where('status', '!=', 'separated');
        if ($run->factory_id) {
            $q->where('factory_id', $run->factory_id);
        }
        if ($run->unit_id) {
            $q->where('unit_id', $run->unit_id);
        }

        return $q->orderBy('employee_code');
    }

    /** (Re)calculate a whole run. */
    public function processAll(): void
    {
        $ids = static::employeesFor($this->run)->pluck('id');
        $this->run->update(['status' => 'processing', 'employees_count' => $ids->count(), 'processed_count' => 0]);
        PayrollItem::where('payroll_run_id', $this->run->id)->whereNotIn('employee_id', $ids)->delete();
        foreach ($ids->chunk(100) as $chunk) {
            $this->processChunk($chunk->all());
        }
        $this->finish();
    }

    public function processChunk(array $ids): void
    {
        $emps = Employee::withoutGlobalScopes()->with('salaries')->whereIn('id', $ids)->get();
        DB::transaction(function () use ($emps) {
            foreach ($emps as $e) {
                $v = $this->calculate($e);
                PayrollItem::updateOrCreate(['payroll_run_id' => $this->run->id, 'employee_id' => $e->id], $v);
            }
        });
        $this->run->increment('processed_count', count($ids));
    }

    public function finish(): void
    {
        $t = PayrollItem::where('payroll_run_id', $this->run->id)
            ->selectRaw('count(*) c, sum(gross_earning) g, sum(ot_amount) ot, sum(total_deduction) d, sum(net_pay) n')->first();
        $this->run->update(['status' => 'draft', 'employees_count' => (int) $t->c, 'processed_count' => (int) $t->c,
            'total_gross' => (float) $t->g, 'total_ot' => (float) $t->ot, 'total_deduction' => (float) $t->d, 'total_net' => (float) $t->n]);
    }

    public function calculate(Employee $e): array
    {
        $mStart = $this->run->month->copy()->startOfMonth();
        $mEnd = $mStart->copy()->endOfMonth()->startOfDay();
        $monthDays = setting('month_days_basis') === '30' ? 30 : $mStart->daysInMonth;
        $from = $e->joining_date->gt($mStart) ? $e->joining_date->copy() : $mStart->copy();
        $to = $e->separated_at && $e->separated_at->lt($mEnd) ? $e->separated_at->copy() : $mEnd->copy();
        $windowDays = (int) round($from->diffInDays($to)) + 1;
        $fullMonth = $from->eq($mStart) && $to->eq($mEnd);

        $sal = $e->salaryOn($to) ?? $e->salaryOn($mEnd);
        $gross = (float) ($sal->gross ?? 0);
        $basic = (float) ($sal->basic ?? 0);
        $comp = ['basic' => $basic, 'house_rent' => (float) ($sal->house_rent ?? 0), 'medical' => (float) ($sal->medical ?? 0), 'conveyance' => (float) ($sal->conveyance ?? 0), 'food' => (float) ($sal->food ?? 0), 'other' => (float) ($sal->other ?? 0)];
        $factor = $fullMonth ? 1 : min(1, $windowDays / $monthDays);
        $earned = array_map(fn ($v) => round($v * $factor, 2), $comp);
        $earnedGross = round(array_sum($earned), 2);

        // attendance
        $days = AttendanceDay::withoutGlobalScopes()->where('employee_id', $e->id)->whereBetween('date', [$from->toDateString(), $to->toDateString()])->get();
        $c = $days->countBy('status');
        $present = $days->whereIn('status', ['present', 'late', 'half_day'])->count();
        $missing = max(0, $windowDays - $days->count());
        $absent = (int) ($c['absent'] ?? 0) + $missing; // a day without any attendance record is treated as absent
        $leave = (int) ($c['leave'] ?? 0);
        $weekend = (int) ($c['weekend'] ?? 0) + (int) ($c['weekend_work'] ?? 0);
        $holiday = (int) ($c['holiday'] ?? 0) + (int) ($c['holiday_work'] ?? 0);
        $lateDays = (int) ($c['late'] ?? 0);
        $otMinutes = (int) $days->sum('ot_minutes');
        $otHours = round($otMinutes / 60, 2);
        $nightDays = $days->where('is_night', true)->count();
        $tiffinAfter = (string) setting('tiffin_after', '19:30');
        $tiffinDays = $days->filter(fn ($d) => $d->out_time && ($d->out_time->toDateString() > $d->date->toDateString() || $d->out_time->format('H:i') >= $tiffinAfter))->count();
        $dutyDays = (int) ($c['weekend_work'] ?? 0) + (int) ($c['holiday_work'] ?? 0);

        // earnings
        $otRate = round($basic / max(1, (float) setting('ot_divisor', 208)) * (float) setting('ot_multiplier', 2), 4);
        $otAmount = round($otRate * $otHours, 2);
        $isWorker = $e->employee_type === 'worker';
        $bonusOk = $isWorker && $fullMonth && $absent === 0 && $lateDays <= (int) setting('attendance_bonus_max_late', 2) && ($leave === 0 || setting('attendance_bonus_allow_leave'));
        $attBonus = $bonusOk ? (float) setting('attendance_bonus_amount') : 0;
        $night = $isWorker ? $nightDays * (float) setting('night_allowance_amount') : 0;
        $tiffin = $isWorker ? $tiffinDays * (float) setting('tiffin_amount') : 0;
        $holidayPay = 0;
        if (! setting('weekend_work_as_ot') && $dutyDays) {
            $base = setting('holiday_pay_basis') === 'basic' ? $basic : $gross;
            $holidayPay = round($dutyDays * $base / 30 * (float) setting('holiday_pay_multiplier', 1), 2);
        }
        $adj = PayrollAdjustment::withoutGlobalScopes()->where('employee_id', $e->id)->whereDate('month', $mStart)->get();
        $incentive = (float) $adj->where('type', 'earning')->where('head', 'incentive')->sum('amount');
        $otherEarning = (float) $adj->where('type', 'earning')->where('head', '!=', 'incentive')->sum('amount');
        $otherDeduction = (float) $adj->where('type', 'deduction')->sum('amount');

        // absence
        $absentBase = setting('absent_deduction_basis') === 'gross' ? $gross : $basic;
        $absentDeduction = round($absent * $absentBase / max(1, (float) setting('absent_divisor', 30)), 2);
        $absentDeduction = min($absentDeduction, $earnedGross);

        // piece rate with minimum wage top-up
        $piece = 0;
        $topup = 0;
        if ($e->salary_type === 'piece') {
            $piece = round((float) PieceWork::withoutGlobalScopes()->where('employee_id', $e->id)->whereBetween('date', [$from->toDateString(), $to->toDateString()])->sum('amount'), 2);
            $minimum = round($earnedGross - $absentDeduction, 2);
            $topup = setting('piece_rate_topup') ? max(0, round($minimum - $piece, 2)) : 0;
            $basePay = $piece + $topup;
            $absentForSheet = 0; // absence is already reflected in the minimum
        } else {
            $basePay = $earnedGross;
            $absentForSheet = $absentDeduction;
        }

        $grossEarning = round($basePay + $otAmount + $attBonus + $night + $tiffin + $holidayPay + $incentive + $otherEarning, 2);

        // deductions
        $advance = 0;
        $loanParts = [];
        foreach (Loan::withoutGlobalScopes()->where('employee_id', $e->id)->where('status', 'running')->whereDate('start_month', '<=', $mStart)->get() as $loan) {
            $already = (float) LoanRepayment::where('loan_id', $loan->id)->whereDate('month', $mStart)->sum('amount');
            $amt = $already > 0 ? $already : min((float) $loan->installment, $loan->balance());
            if ($amt > 0) {
                $advance += $amt;
                $loanParts[$loan->id] = round($amt, 2);
            }
        }
        $tax = (float) $e->tax_monthly;
        $pre = $grossEarning - $absentForSheet - $advance - $tax - $otherDeduction;
        $stamp = $e->stamp_applicable && $pre >= (float) setting('stamp_min_net', 0) && $pre > 0 ? (float) setting('stamp_amount', 10) : 0;
        $totalDeduction = round($absentForSheet + $advance + $stamp + $tax + $otherDeduction, 2);
        $net = round($grossEarning - $totalDeduction);

        return [
            'month_days' => $monthDays, 'payable_days' => $windowDays - $absent, 'present_days' => $present, 'absent_days' => $absent,
            'leave_days' => $leave, 'holiday_days' => $holiday, 'weekend_days' => $weekend, 'late_days' => $lateDays, 'night_days' => $nightDays,
            'ot_hours' => $otHours,
            'gross' => $gross, 'basic' => $basic, 'house_rent' => $comp['house_rent'], 'medical' => $comp['medical'], 'conveyance' => $comp['conveyance'], 'food' => $comp['food'],
            'ot_rate' => $otRate, 'ot_amount' => $otAmount, 'attendance_bonus' => $attBonus, 'night_allowance' => $night, 'tiffin' => $tiffin,
            'holiday_pay' => $holidayPay, 'incentive' => $incentive, 'piece_earning' => $piece, 'topup' => $topup, 'other_earning' => $otherEarning,
            'gross_earning' => $grossEarning, 'absent_deduction' => $absentForSheet, 'advance_deduction' => round($advance, 2), 'stamp' => $stamp,
            'tax' => $tax, 'other_deduction' => $otherDeduction, 'total_deduction' => $totalDeduction, 'net_pay' => $net,
            'payment_method' => $e->payment_method ?: 'cash',
            'breakdown' => [
                'window' => [$from->toDateString(), $to->toDateString()], 'window_days' => $windowDays, 'full_month' => $fullMonth,
                'earned' => $earned, 'earned_gross' => $earnedGross, 'missing_days' => $missing, 'tiffin_days' => $tiffinDays, 'duty_days' => $dutyDays,
                'ot_minutes' => $otMinutes, 'ot_flag_days' => $days->where('ot_flag', true)->count(), 'loans' => $loanParts,
                'salary_effective' => $sal?->effective_from?->toDateString(), 'salary_type' => $e->salary_type,
                'min_wage_for_days' => $e->salary_type === 'piece' ? round($earnedGross - $absentDeduction, 2) : null,
                'rounding' => round($net - ($grossEarning - $totalDeduction), 2),
            ],
        ];
    }

    /** On lock: record loan recoveries; close finished loans. */
    public static function postLoans(PayrollRun $run): void
    {
        $month = $run->month->copy()->startOfMonth()->toDateString();
        foreach (PayrollItem::where('payroll_run_id', $run->id)->where('advance_deduction', '>', 0)->get() as $item) {
            foreach (($item->breakdown['loans'] ?? []) as $loanId => $amt) {
                $loan = Loan::withoutGlobalScopes()->find($loanId);
                if (! $loan || LoanRepayment::where('loan_id', $loanId)->where('month', $month)->exists()) {
                    continue;
                }
                LoanRepayment::create(['loan_id' => $loanId, 'payroll_item_id' => $item->id, 'month' => $month, 'amount' => $amt]);
                $loan->paid_amount = round((float) $loan->paid_amount + $amt, 2);
                if ($loan->balance() <= 0.009) {
                    $loan->status = 'closed';
                }
                $loan->save();
            }
        }
    }

    public static function monthOf($v): Carbon
    {
        return Carbon::parse(strlen((string) $v) === 7 ? $v.'-01' : $v)->startOfMonth();
    }
}
