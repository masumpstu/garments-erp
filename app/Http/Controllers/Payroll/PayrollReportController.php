<?php

namespace App\Http\Controllers\Payroll;

use App\Http\Controllers\Controller;
use App\Models\PayrollItem;
use App\Models\PayrollRun;
use App\Support\Excel;
use Carbon\Carbon;
use Illuminate\Http\Request;

class PayrollReportController extends Controller
{
    public const TYPES = [
        'summary' => 'Monthly salary summary (department)',
        'line' => 'Line-wise salary cost',
        'ot-cost' => 'OT cost by department',
        'deductions' => 'Deduction register',
        'trend' => 'Salary cost — last 12 months',
    ];

    public function index()
    {
        return view('payroll.reports', ['types' => self::TYPES, 'runs' => PayrollRun::orderByDesc('month')->limit(12)->get()]);
    }

    protected function items(Request $r, Carbon $month)
    {
        $runIds = PayrollRun::whereDate('month', $month->toDateString())->where('status', '!=', 'processing')->pluck('id');
        $q = PayrollItem::whereIn('payroll_run_id', $runIds);
        foreach (['factory_id', 'unit_id', 'department_id', 'section_id', 'line_id'] as $f) {
            if ($r->filled($f)) {
                $q->whereHas('employee', fn ($e) => $e->where($f, $r->input($f)));
            }
        }

        return $q->with('employee.department', 'employee.line');
    }

    public function show(Request $r, string $type)
    {
        abort_unless(isset(self::TYPES[$type]), 404);
        $latest = PayrollRun::max('month');
        $month = Carbon::parse(substr((string) ($r->input('month') ?: ($latest ?: today()->toDateString())), 0, 7).'-01');
        $items = $type === 'trend' ? collect() : $this->items($r, $month)->get();
        [$headers, $rows, $foot] = match ($type) {
            'summary' => $this->group($items, fn ($i) => $i->employee?->department?->label ?? '—', 'Department'),
            'line' => $this->group($items->filter(fn ($i) => $i->employee?->line_id), fn ($i) => $i->employee?->line?->name, 'Line'),
            'ot-cost' => $this->otCost($items),
            'deductions' => $this->deductions($items),
            'trend' => $this->trend(),
        };
        $title = __(self::TYPES[$type]);
        $sub = $type === 'trend' ? __('Last 12 months') : fmonth($month);
        if ($r->input('export') === 'xlsx') {
            return Excel::download($type.'-salary-report.xlsx', $headers, array_merge($rows, $foot ? [$foot] : []));
        }
        if ($r->input('export') === 'pdf') {
            return \App\Support\Pdf::view('pdf.table', ['title' => $title, 'sub' => $sub, 'headers' => $headers, 'rows' => $rows, 'foot' => $foot], $type.'-salary-report', 'L');
        }

        return view('attendance.report', ['type' => 'payroll-'.$type, 'title' => $title, 'period' => $type === 'trend' ? 'none' : 'month', 'sub' => $sub, 'headers' => $headers, 'rows' => $rows, 'foot' => $foot,
            'date' => today(), 'from' => today(), 'to' => today(), 'month' => $month, 'pdf' => true]);
    }

    protected function group($items, callable $key, string $label): array
    {
        $rows = [];
        $t = array_fill(0, 8, 0);
        foreach ($items->groupBy($key)->sortKeys() as $name => $g) {
            $v = [$g->count(), $g->sum('gross'), $g->sum('ot_amount'), $g->sum(fn ($i) => $i->attendance_bonus + $i->night_allowance + $i->tiffin + $i->holiday_pay + $i->incentive + $i->other_earning + $i->topup), $g->sum('piece_earning'), $g->sum('gross_earning'), $g->sum('total_deduction'), $g->sum('net_pay')];
            foreach ($v as $k => $x) {
                $t[$k] += $x;
            }
            $rows[] = array_merge([$name], [n($v[0])], array_map(fn ($x) => money($x, 0), array_slice($v, 1)));
        }
        $headers = [__($label), __('Heads'), __('Gross salary'), __('OT amount'), __('Allowances & bonus'), __('Piece earning'), __('Total earning'), __('Deduction'), __('Net pay')];

        return [$headers, $rows, $rows ? array_merge([__('Total')], [n($t[0])], array_map(fn ($x) => money($x, 0), array_slice($t, 1))) : null];
    }

    protected function otCost($items): array
    {
        $rows = [];
        $t = [0, 0, 0, 0];
        foreach ($items->groupBy(fn ($i) => $i->employee?->department?->label ?? '—')->sortKeys() as $name => $g) {
            $withOt = $g->where('ot_hours', '>', 0);
            $flag = $g->sum(fn ($i) => $i->breakdown['ot_flag_days'] ?? 0);
            $v = [$withOt->count(), $g->sum('ot_hours'), $g->sum('ot_amount'), $flag];
            foreach ($v as $k => $x) {
                $t[$k] += $x;
            }
            $rows[] = [$name, n($v[0]), n($v[1], 1), money($v[2], 0), $withOt->count() ? n($v[1] / $withOt->count(), 1) : '0', $flag ? '⚑ '.n($flag) : n(0)];
        }

        return [[__('Department'), __('People with OT'), __('OT hours'), __('OT amount'), __('Avg OT hours / person'), __('Red-flag OT days')], $rows,
            $rows ? [__('Total'), n($t[0]), n($t[1], 1), money($t[2], 0), $t[0] ? n($t[1] / $t[0], 1) : '0', n($t[3])] : null];
    }

    protected function deductions($items): array
    {
        $rows = $items->filter(fn ($i) => $i->total_deduction > 0)->sortBy(fn ($i) => $i->employee?->employee_code)->map(fn ($i) => [
            bn_digits($i->employee?->employee_code), $i->employee?->label, money($i->absent_deduction, 0), money($i->advance_deduction, 0), money($i->stamp, 0), money($i->tax, 0), money($i->other_deduction, 0), money($i->total_deduction, 0),
        ])->values()->all();
        $f = fn ($c) => money($items->sum($c), 0);

        return [[__('ID'), __('Name'), __('Absent'), __('Advance/loan'), __('Stamp'), __('Tax'), __('Other'), __('Total')], $rows,
            $rows ? ['', __('Total'), $f('absent_deduction'), $f('advance_deduction'), $f('stamp'), $f('tax'), $f('other_deduction'), $f('total_deduction')] : null];
    }

    protected function trend(): array
    {
        $runs = PayrollRun::where('status', '!=', 'processing')->where('month', '>=', today()->subMonths(11)->startOfMonth()->toDateString())->orderBy('month')->get()->groupBy(fn ($r) => $r->month->format('Y-m'));
        $rows = [];
        foreach ($runs as $m => $g) {
            $rows[] = [fmonth(Carbon::parse($m.'-01')), n($g->sum('employees_count')), money($g->sum('total_gross'), 0), money($g->sum('total_ot'), 0), money($g->sum('total_deduction'), 0), money($g->sum('total_net'), 0), label($g->first()->status)];
        }

        return [[__('Month'), __('Employees'), __('Total earning'), __('OT amount'), __('Deduction'), __('Net pay'), __('Status')], $rows, null];
    }
}
