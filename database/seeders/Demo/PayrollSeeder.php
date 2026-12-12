<?php

namespace Database\Seeders\Demo;

use App\Models\Employee;
use App\Models\Loan;
use App\Models\PayrollAdjustment;
use App\Models\PayrollRun;
use App\Services\PayrollService;

/** A few advances and incentives, then last month's payroll left in "review" so the approval flow can be tried. */
class PayrollSeeder
{
    public function runFor(int $cid): void
    {
        $month = now()->subMonthNoOverflow()->startOfMonth();
        $workers = Employee::withoutGlobalScopes()->where('company_id', $cid)->where('employee_type', 'worker')->inRandomOrder()->limit(12)->get();
        foreach ($workers->take(6) as $e) {
            Loan::withoutGlobalScopes()->create(['company_id' => $cid, 'employee_id' => $e->id, 'type' => 'advance', 'amount' => 6000, 'installment' => 1000,
                'start_month' => $month->toDateString(), 'status' => 'running', 'note' => 'Salary advance']);
        }
        foreach ($workers->slice(6) as $e) {
            PayrollAdjustment::withoutGlobalScopes()->create(['company_id' => $cid, 'employee_id' => $e->id, 'month' => $month->toDateString(),
                'type' => 'earning', 'head' => 'incentive', 'amount' => 500, 'note' => 'Line target achieved']);
        }
        $run = PayrollRun::withoutGlobalScopes()->create(['company_id' => $cid, 'month' => $month->toDateString(), 'status' => 'draft', 'notes' => 'Demo payroll']);
        (new PayrollService($run))->processAll();
        $run->update(['status' => 'review']);
    }
}
