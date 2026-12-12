<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\Loan;
use App\Models\PayrollItem;
use App\Models\Separation;
use Carbon\Carbon;

/**
 * Final settlement on separation. Rules (days of basic per year etc.) come from Settings > HR & final settlement.
 */
class SettlementService
{
    public static function calculate(Separation $s): array
    {
        $e = Employee::withoutGlobalScopes()->findOrFail($s->employee_id);
        $lwd = Carbon::parse($s->last_working_date);
        $sal = $e->salaryOn($lwd);
        $gross = (float) ($sal->gross ?? 0);
        $basic = (float) ($sal->basic ?? 0);
        $basicDay = round($basic / 30, 4);
        $grossDay = round($gross / 30, 4);

        $totalMonths = $e->joining_date->diffInMonths($lwd);
        $years = intdiv((int) $totalMonths, 12);
        $rem = (int) $totalMonths % 12;
        $countYears = $years + ($rem >= 6 ? 1 : 0); // more than six months is counted as a year

        // service benefit
        $sbDays = 0;
        $rule = '';
        switch ($s->type) {
            case 'resignation':
                if ($years >= 10) {
                    $sbDays = (float) setting('sb_resignation_10_plus');
                    $rule = '10+';
                } elseif ($years >= 5) {
                    $sbDays = (float) setting('sb_resignation_5_10');
                    $rule = '5-10';
                }
                break;
            case 'termination': case 'discharge': case 'retirement':
                $sbDays = (float) setting('sb_'.$s->type);
                break;
            case 'death':
                if ($years >= (int) setting('sb_death_min_years')) {
                    $sbDays = (float) setting('sb_death');
                }
                break;
        }
        $serviceBenefit = round($sbDays * $countYears * $basicDay, 2);

        // earned leave due
        $elDays = LeaveService::earnedBalance($e, $lwd);
        $elRate = setting('el_encash_basis') === 'basic' ? $basicDay : $grossDay;
        $leavePay = round($elDays * $elRate, 2);

        // notice pay
        $noticePay = 0;
        $noticeDeduction = 0;
        if ($s->type === 'termination') {
            $short = max(0, (int) setting('notice_days_termination') - (int) $s->notice_given_days);
            $noticePay = round($short * $basicDay, 2);
        } elseif ($s->type === 'resignation') {
            $short = max(0, (int) setting('notice_days_resignation') - (int) $s->notice_given_days);
            $noticeDeduction = round($short * $basicDay, 2);
        }

        // salary of the last month's worked days when that month is not paid by payroll
        $monthStart = $lwd->copy()->startOfMonth();
        $paid = PayrollItem::whereHas('run', fn ($q) => $q->where('month', $monthStart->toDateString())->whereIn('status', ['approved', 'locked']))->where('employee_id', $e->id)->exists();
        $unpaidDays = $paid ? 0 : (int) round($monthStart->diffInDays($lwd)) + 1;
        $unpaidSalary = round($unpaidDays * $gross / $lwd->daysInMonth, 2);

        $loan = (float) Loan::withoutGlobalScopes()->where('employee_id', $e->id)->where('status', 'running')->get()->sum(fn ($l) => $l->balance());

        $earnings = $serviceBenefit + $leavePay + $noticePay + $unpaidSalary;
        $deductions = $noticeDeduction + $loan;

        return [
            'gross' => $gross, 'basic' => $basic,
            'service' => ['years' => $years, 'months' => $rem, 'counted_years' => $countYears],
            'lines' => [
                ['key' => 'unpaid_salary', 'label' => 'Unpaid salary ('.$unpaidDays.' days)', 'amount' => $unpaidSalary, 'type' => 'earning'],
                ['key' => 'earned_leave', 'label' => 'Earned leave due ('.$elDays.' days)', 'amount' => $leavePay, 'type' => 'earning'],
                ['key' => 'service_benefit', 'label' => 'Service benefit ('.$sbDays.' days × '.$countYears.' years basic)', 'amount' => $serviceBenefit, 'type' => 'earning'],
                ['key' => 'notice_pay', 'label' => 'Notice pay', 'amount' => $noticePay, 'type' => 'earning'],
                ['key' => 'notice_deduction', 'label' => 'Notice shortfall deduction', 'amount' => $noticeDeduction, 'type' => 'deduction'],
                ['key' => 'loan', 'label' => 'Outstanding advance / loan', 'amount' => $loan, 'type' => 'deduction'],
            ],
            'earnings' => round($earnings, 2),
            'deductions' => round($deductions, 2),
            'net' => round($earnings - $deductions, 2),
            'el_days' => $elDays, 'sb_days' => $sbDays, 'rule' => $rule,
        ];
    }
}
