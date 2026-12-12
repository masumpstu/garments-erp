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
        $this->pieceWork($cid);
        $run = PayrollRun::withoutGlobalScopes()->create(['company_id' => $cid, 'month' => $month->toDateString(), 'status' => 'draft', 'notes' => 'Demo payroll']);
        (new PayrollService($run))->processAll();
        $run->update(['status' => 'review']);
    }

    /** Daily piece-rate output for piece-rate operators on the days they worked; some earn below the minimum to show the top-up. */
    protected function pieceWork(int $cid): void
    {
        $orders = \App\Models\Order::withoutGlobalScopes()->where('company_id', $cid)->orderBy('id')->get();
        if ($orders->isEmpty()) {
            return;
        }
        $ops = \App\Models\Operation::withoutGlobalScopes()->where('company_id', $cid)->get()->groupBy('style_id');
        $emps = Employee::withoutGlobalScopes()->where('company_id', $cid)->where('salary_type', 'piece')->get();
        $days = \App\Models\AttendanceDay::withoutGlobalScopes()->whereIn('employee_id', $emps->pluck('id'))
            ->whereIn('status', \App\Services\AttendanceService::WORKED)->get()->groupBy('employee_id');
        $rows = [];
        foreach ($emps as $i => $e) {
            $order = $orders[($e->line_id ?? 0) % $orders->count()];
            $list = $ops[$order->style_id] ?? collect();
            if ($list->isEmpty()) {
                continue;
            }
            $op = $list[$i % $list->count()];
            $daily = $i % 3 === 0 ? mt_rand(480, 600) : mt_rand(700, 950); // Tk per day
            foreach ($days[$e->id] ?? [] as $d) {
                $qty = max(1, (int) round($daily * mt_rand(90, 110) / 100 / max(0.01, (float) $op->rate)));
                $rows[] = ['company_id' => $cid, 'employee_id' => $e->id, 'date' => $d->date->toDateString(), 'order_id' => $order->id, 'operation_id' => $op->id,
                    'qty' => $qty, 'rate' => $op->rate, 'amount' => round($qty * $op->rate, 2), 'created_at' => now(), 'updated_at' => now()];
            }
        }
        foreach (array_chunk($rows, 500) as $chunk) {
            \App\Models\PieceWork::insert($chunk);
        }
    }
}
