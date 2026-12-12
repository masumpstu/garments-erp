<?php

namespace App\Http\Controllers;

use App\Models\AccountHead;
use App\Models\AttendanceDay;
use App\Models\Department;
use App\Models\Employee;
use App\Models\ExportLc;
use App\Models\HourlyOutput;
use App\Models\Order;
use App\Models\PayrollItem;
use App\Models\PayrollRun;
use App\Models\PurchaseOrder;
use App\Models\Shipment;
use App\Models\StockMove;
use App\Models\TnaTask;
use App\Models\VoucherLine;
use App\Services\AccountingService;
use App\Services\AlertService;
use App\Services\AttendanceService;
use App\Services\InventoryService;
use App\Services\ProductionService;
use Carbon\Carbon;

/** One dashboard; each block appears only for roles allowed to see that module. */
class DashboardController extends Controller
{
    public function index()
    {
        $today = today();
        $d = ['alerts' => AlertService::forUser(), 'blocks' => []];

        if (can('employees.view') || can('attendance.view')) {
            $d['blocks'][] = 'hr';
            $emp = Employee::active();
            $d['hr'] = [
                'workers' => (clone $emp)->where('employee_type', 'worker')->count(),
                'staff' => (clone $emp)->where('employee_type', '!=', 'worker')->count(),
                'female' => (clone $emp)->where('gender', 'female')->count(),
            ];
            // the latest day that has been processed (today before the first punches come in → yesterday)
            $day = AttendanceDay::whereDate('date', '<=', $today)->max('date');
            $day = $day ? Carbon::parse($day) : $today;
            $st = AttendanceDay::whereDate('date', $day)->selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status');
            $d['att'] = ['date' => $day, 'present' => collect(AttendanceService::WORKED)->sum(fn ($s) => $st[$s] ?? 0), 'late' => $st['late'] ?? 0,
                'absent' => $st['absent'] ?? 0, 'leave' => $st['leave'] ?? 0,
                'ot_hours' => round(AttendanceDay::whereBetween('date', [$day->copy()->startOfMonth()->toDateString(), $day->toDateString()])->sum('ot_minutes') / 60),
                'ot_flags' => AttendanceDay::whereDate('date', $day)->where('ot_flag', true)->count()];
            $trend = AttendanceDay::whereDate('date', '>', $day->copy()->subDays(14))->whereDate('date', '<=', $day)
                ->selectRaw('date, status, count(*) c')->groupBy('date', 'status')->get()->groupBy(fn ($r) => substr($r->date, 0, 10));
            $d['att_chart'] = ['labels' => $trend->keys()->map(fn ($k) => fdate($k, 'd M'))->values(),
                'present' => $trend->map(fn ($g) => $g->whereIn('status', AttendanceService::WORKED)->sum('c'))->values(),
                'absent' => $trend->map(fn ($g) => $g->where('status', 'absent')->sum('c'))->values()];
            $dept = Employee::active()->selectRaw('department_id, count(*) c')->groupBy('department_id')->pluck('c', 'department_id');
            $names = Department::whereIn('id', $dept->keys()->filter())->get()->keyBy('id');
            $d['dept_chart'] = ['labels' => $dept->keys()->map(fn ($id) => $id && isset($names[$id]) ? localized_name($names[$id]) : __('Other'))->values(), 'data' => $dept->values()];
        }

        if (can('payroll.view')) {
            $d['blocks'][] = 'payroll';
            $run = PayrollRun::latest('month')->first();
            $d['payroll'] = $run ? ['run' => $run, 'net' => (float) PayrollItem::where('payroll_run_id', $run->id)->sum('net_pay'),
                'ot' => (float) PayrollItem::where('payroll_run_id', $run->id)->sum('ot_amount'), 'count' => PayrollItem::where('payroll_run_id', $run->id)->count()] : null;
        }

        if (can('production.view')) {
            $d['blocks'][] = 'production';
            $pday = HourlyOutput::whereDate('date', '<=', $today)->max('date');
            $pday = $pday ? Carbon::parse($pday) : $today;
            $lines = ProductionService::lineDay($pday);
            $d['prod'] = ['date' => $pday, 'output' => $lines->sum('output'), 'target' => $lines->sum(fn ($l) => $l->target_hour * max($l->hours, 0)),
                'eff' => $lines->where('output', '>', 0)->avg('efficiency') ?? 0, 'dhu' => $lines->whereNotNull('dhu')->avg('dhu'), 'lines' => $lines];
            $d['line_chart'] = ['labels' => $lines->map(fn ($l) => $l->line->name)->values(), 'output' => $lines->pluck('output')->values(),
                'target' => $lines->map(fn ($l) => $l->target_hour * max($l->hours, 0))->values()];
            $out = HourlyOutput::whereDate('date', '>', $pday->copy()->subDays(14))->selectRaw('date, sum(qty) q')->groupBy('date')->orderBy('date')->get();
            $d['out_chart'] = ['labels' => $out->map(fn ($r) => fdate($r->date, 'd M'))->values(), 'data' => $out->pluck('q')->map(fn ($v) => (int) $v)->values()];
        }

        if (can('merchandising.view')) {
            $d['blocks'][] = 'merch';
            $running = ProductionService::runningOrders();
            $d['merch'] = ['running' => $running->count(), 'qty' => $running->sum('quantity'),
                'value' => $running->sum(fn ($o) => $o->quantity * (float) $o->fob * AccountingService::rate($o->currency)),
                'tna_late' => TnaTask::whereNull('actual_date')->whereDate('planned_date', '<', $today)->count(),
                'upcoming' => Order::with('buyer', 'style')->whereNotIn('status', ['shipped', 'cancelled', 'closed'])->whereBetween('shipment_date', [$today->toDateString(), $today->copy()->addDays(45)->toDateString()])->orderBy('shipment_date')->limit(6)->get()];
            if (can('production.view')) {
                $wip = ProductionService::wip($running);
                $d['wip'] = $wip;
            }
        }

        if (can('inventory.view') || can('procurement.view')) {
            $d['blocks'][] = 'store';
            $val = StockMove::selectRaw('item_id, sum(qty) q')->groupBy('item_id')->pluck('q', 'item_id')
                ->sum(fn ($q, $id) => max(0, (float) $q) * AccountingService::avgRate($id));
            $d['store'] = ['low' => InventoryService::lowStock()->count(), 'value' => $val,
                'po_open' => PurchaseOrder::whereIn('status', ['approved', 'partial'])->count(), 'po_draft' => PurchaseOrder::where('status', 'draft')->count()];
        }

        if (can('commercial.view')) {
            $d['blocks'][] = 'commercial';
            $d['commercial'] = ['lc_open' => ExportLc::whereNotIn('status', ['closed', 'realized'])->sum('value'),
                'ship_month' => Shipment::whereNotNull('ex_factory_date')->whereBetween('ex_factory_date', [$today->copy()->startOfMonth()->toDateString(), $today->toDateString()])->sum('quantity'),
                'ship_due' => Shipment::whereNull('ex_factory_date')->whereBetween('planned_date', [$today->toDateString(), $today->copy()->addDays(30)->toDateString()])->count()];
        }

        if (can('accounts.view')) {
            $d['blocks'][] = 'accounts';
            $t = AccountingService::totals($today->toDateString());
            $keys = AccountHead::whereNotNull('system_key')->pluck('id', 'system_key');
            $bal = fn ($k, $asset = true) => isset($keys[$k], $t[$keys[$k]]) ? ($asset ? 1 : -1) * ((float) $t[$keys[$k]]->dr - (float) $t[$keys[$k]]->cr) : 0;
            $m = AccountingService::totals($today->toDateString(), $today->copy()->startOfMonth()->toDateString());
            $types = AccountHead::pluck('type', 'id');
            $d['acc'] = ['cash' => $bal('cash') + $bal('bank'), 'receivable' => $bal('receivable'), 'payable' => $bal('payable', false), 'salary' => $bal('salary_payable', false),
                'income' => $m->filter(fn ($x) => ($types[$x->h] ?? '') === 'income')->sum(fn ($x) => $x->cr - $x->dr),
                'expense' => $m->filter(fn ($x) => ($types[$x->h] ?? '') === 'expense')->sum(fn ($x) => $x->dr - $x->cr)];
        }

        if (! $d['blocks'] && can('self_service.view')) {
            return redirect()->route('my.home');
        }

        return view('dashboard', $d);
    }
}
