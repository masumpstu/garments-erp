<?php

namespace App\Http\Controllers\Payroll;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessPayrollChunk;
use App\Models\PayrollItem;
use App\Models\PayrollRun;
use App\Services\PayrollService;
use App\Services\SmsService;
use App\Support\Excel;
use App\Support\Pdf;
use Illuminate\Http\Request;

/** Monthly payroll: Draft → Review → Approved → Locked. Only a draft can be recalculated. */
class PayrollController extends Controller
{
    public function index()
    {
        return view('payroll.index', ['runs' => PayrollRun::with('unit', 'factory')->orderByDesc('month')->paginate(24)]);
    }

    public function store(Request $r)
    {
        $d = $r->validate(['month' => 'required|date_format:Y-m', 'factory_id' => 'nullable|integer', 'unit_id' => 'nullable|integer', 'notes' => 'nullable|max:500']);
        $month = PayrollService::monthOf($d['month']);
        $exists = PayrollRun::whereDate('month', $month)->where(fn ($q) => $q->whereNull('unit_id')->orWhere('unit_id', $d['unit_id'] ?? null))->exists();
        if ($exists) {
            return back()->with('err', __('A payroll for this month and unit already exists.'));
        }
        $run = PayrollRun::create(['month' => $month->toDateString(), 'factory_id' => $d['factory_id'] ?? null, 'unit_id' => $d['unit_id'] ?? null, 'notes' => $d['notes'] ?? null, 'status' => 'draft', 'created_by' => auth()->id()]);

        return $this->runProcess($run);
    }

    protected function runProcess(PayrollRun $run)
    {
        $svc = new PayrollService($run);
        $ids = PayrollService::employeesFor($run)->pluck('id');
        if ($ids->count() <= (int) setting('payroll_sync_limit', 400)) {
            $svc->processAll();

            return redirect()->route('payroll.show', $run)->with('ok', __('Payroll calculated for :n employees.', ['n' => n($ids->count())]));
        }
        PayrollItem::where('payroll_run_id', $run->id)->whereNotIn('employee_id', $ids)->delete();
        $run->update(['status' => 'processing', 'employees_count' => $ids->count(), 'processed_count' => 0]);
        $chunks = $ids->chunk(100)->values();
        foreach ($chunks as $i => $chunk) {
            ProcessPayrollChunk::dispatch($run->id, $chunk->values()->all(), $i === $chunks->count() - 1);
        }

        return redirect()->route('payroll.show', $run)->with('ok', __('Payroll is being calculated in the background (:n employees). This page refreshes by itself.', ['n' => n($ids->count())]));
    }

    public function show(Request $r, PayrollRun $payroll)
    {
        $q = $this->items($payroll, $r);
        $totals = (clone $q)->reorder()->selectRaw('count(*) c, sum(gross_earning) g, sum(ot_amount) ot, sum(ot_hours) oth, sum(total_deduction) d, sum(net_pay) n, sum(topup) t, sum(attendance_bonus) ab')->first();
        $warnings = [
            'missing' => (clone $q)->get(['breakdown'])->filter(fn ($i) => ($i->breakdown['missing_days'] ?? 0) > 0)->count(),
            'ot_flags' => (clone $q)->get(['breakdown'])->sum(fn ($i) => $i->breakdown['ot_flag_days'] ?? 0),
            'no_salary' => (clone $q)->where('gross', '<=', 0)->count(),
        ];

        return view('payroll.show', ['run' => $payroll, 'items' => $q->with('employee.designation', 'employee.line')->paginate(50)->withQueryString(), 'totals' => $totals, 'warnings' => $warnings]);
    }

    protected function items(PayrollRun $run, Request $r)
    {
        $q = PayrollItem::where('payroll_run_id', $run->id)
            ->orderBy(\App\Models\Employee::withoutGlobalScopes()->select('employee_code')->whereColumn('employees.id', 'payroll_items.employee_id'));
        foreach (['unit_id', 'line_id', 'department_id', 'section_id'] as $f) {
            if ($r->filled($f)) {
                $q->whereHas('employee', fn ($e) => $e->where($f, $r->input($f)));
            }
        }
        if ($r->filled('employee_type')) {
            $q->whereHas('employee', fn ($e) => $e->where('employee_type', $r->input('employee_type')));
        }
        if ($r->filled('payment_method')) {
            $q->where('payment_method', $r->input('payment_method'));
        }
        if ($r->filled('employee_id')) {
            $q->where('employee_id', $r->input('employee_id'));
        }
        if ($r->filled('q')) {
            $s = $r->input('q');
            $q->whereHas('employee', fn ($e) => $e->where(fn ($w) => $w->where('name', 'like', "%$s%")->orWhere('name_bn', 'like', "%$s%")->orWhere('employee_code', 'like', "%$s%")));
        }

        return $q;
    }

    public function progress(PayrollRun $payroll)
    {
        return response()->json($payroll->only('status', 'employees_count', 'processed_count'));
    }

    public function recalculate(PayrollRun $payroll)
    {
        abort_unless(in_array($payroll->status, ['draft', 'processing']), 422, __('Only a draft payroll can be recalculated.'));

        return $this->runProcess($payroll);
    }

    public function transition(Request $r, PayrollRun $payroll, string $to)
    {
        $user = auth()->user();
        $allowed = [
            'review' => [['draft'], 'payroll.edit'],
            'draft' => [['review', 'approved'], 'payroll.approve'],
            'approved' => [['review'], 'payroll.approve'],
            'locked' => [['approved'], 'payroll.lock'],
        ];
        abort_unless(isset($allowed[$to]), 404);
        [$from, $perm] = $allowed[$to];
        abort_unless(in_array($payroll->status, $from, true), 422, __('This step is not possible from the current status.'));
        abort_unless($user->hasPermission($perm), 403);
        $data = ['status' => $to];
        if ($to === 'review') {
            $data['reviewed_by'] = $user->id;
        }
        if ($to === 'approved') {
            abort_if($payroll->created_by === $user->id && $payroll->reviewed_by === $user->id && ! $user->isSuperAdmin(), 403, __('The same person cannot prepare and approve a payroll.'));
            $data['approved_by'] = $user->id;
        }
        if ($to === 'locked') {
            $data += ['locked_by' => $user->id, 'locked_at' => now()];
        }
        $payroll->update($data);
        if ($to === 'approved') {
            \App\Services\AccountingService::postPayroll($payroll);
        } elseif ($to === 'draft') {
            \App\Services\AccountingService::unpost($payroll->company_id, 'payroll', $payroll->id);
        }
        if ($to === 'locked') {
            PayrollService::postLoans($payroll);
            if (setting('sms_enabled') && setting('sms_on_payroll')) {
                foreach (PayrollItem::where('payroll_run_id', $payroll->id)->with('employee')->get() as $i) {
                    if ($i->employee?->phone) {
                        SmsService::send($i->employee->phone, SmsService::template('payroll', ['name' => $i->employee->name_bn ?: $i->employee->name, 'month' => fmonth($payroll->month), 'net' => bnf(n($i->net_pay))]));
                    }
                }
            }
        }

        return back()->with('ok', __('Payroll status: :s', ['s' => label($to)]));
    }

    public function destroy(PayrollRun $payroll)
    {
        abort_unless(in_array($payroll->status, ['draft', 'processing']), 422, __('Only a draft payroll can be deleted.'));
        PayrollItem::where('payroll_run_id', $payroll->id)->delete();
        $payroll->delete();

        return redirect()->route('payroll.index')->with('ok', __('Deleted.'));
    }

    // ---------------- outputs ----------------

    public function payslips(Request $r, PayrollRun $payroll)
    {
        $items = $this->items($payroll, $r)->with('employee.designation', 'employee.line', 'employee.department')->limit(2000)->get();
        abort_if($items->isEmpty(), 404);

        return Pdf::view('pdf.payslips', ['run' => $payroll, 'items' => $items], 'payslips-'.$payroll->month->format('Y-m').'.pdf');
    }

    public function sheet(Request $r, PayrollRun $payroll)
    {
        $items = $this->items($payroll, $r)->with('employee.designation', 'employee.line', 'employee.section', 'employee.department')->get();
        $by = $r->input('group', 'line');
        $groups = $items->groupBy(fn ($i) => match ($by) {
            'section' => $i->employee?->section ? localized_name($i->employee->section) : __('Other'),
            'department' => $i->employee?->department ? localized_name($i->employee->department) : __('Other'),
            default => $i->employee?->line?->name ?? ($i->employee?->department ? localized_name($i->employee->department) : __('Other')),
        })->sortKeys();
        if ($r->input('format') === 'xlsx') {
            $rows = [];
            foreach ($groups as $g => $list) {
                foreach ($list as $i) {
                    $rows[] = [$g, $i->employee?->employee_code, $i->employee?->name, $i->employee?->designation?->name, $i->gross, $i->basic, $i->payable_days, $i->absent_days,
                        $i->ot_hours, $i->ot_rate, $i->ot_amount, $i->attendance_bonus, $i->night_allowance + $i->tiffin + $i->holiday_pay, $i->piece_earning, $i->topup,
                        $i->incentive + $i->other_earning, $i->gross_earning, $i->absent_deduction, $i->advance_deduction, $i->stamp, $i->tax + $i->other_deduction, $i->total_deduction, $i->net_pay, $i->payment_method];
                }
            }

            return Excel::download('salary-sheet-'.$payroll->month->format('Y-m').'.xlsx', ['Group', 'ID', 'Name', 'Designation', 'Gross', 'Basic', 'Payable days', 'Absent', 'OT hours', 'OT rate', 'OT amount',
                'Attendance bonus', 'Night/tiffin/holiday', 'Piece earning', 'Top-up', 'Incentive/other', 'Total earning', 'Absent ded.', 'Advance', 'Stamp', 'Tax/other', 'Total deduction', 'Net pay', 'Payment'], $rows);
        }

        return Pdf::view('pdf.salary-sheet', ['run' => $payroll, 'groups' => $groups], 'salary-sheet-'.$payroll->month->format('Y-m').'.pdf', 'L', 'Legal');
    }

    public function cashSheet(Request $r, PayrollRun $payroll)
    {
        $items = $this->items($payroll, $r)->where('payment_method', 'cash')->with('employee.designation', 'employee.line')->get();

        return Pdf::view('pdf.cash-sheet', ['run' => $payroll, 'items' => $items], 'cash-signature-'.$payroll->month->format('Y-m').'.pdf');
    }

    /** Bank / bKash / Nagad advice list for upload to the bank or MFS portal. */
    public function advice(Request $r, PayrollRun $payroll, string $method)
    {
        abort_unless(in_array($method, ['bank', 'bkash', 'nagad', 'rocket']), 404);
        $items = PayrollItem::where('payroll_run_id', $payroll->id)->where('payment_method', $method)->where('net_pay', '>', 0)->with('employee')->get();
        $m = $payroll->month->format('M-Y');
        if ($method === 'bank') {
            return Excel::download("bank-advice-$m.xlsx", ['SL', 'Employee ID', 'Name', 'Bank', 'Branch', 'Account No', 'Amount', 'Narration'],
                $items->values()->map(fn ($i, $k) => [$k + 1, $i->employee?->employee_code, $i->employee?->name, $i->employee?->bank_name, $i->employee?->bank_branch, $i->employee?->bank_account, $i->net_pay, "Salary $m"])->all());
        }

        return Excel::download("$method-advice-$m.xlsx", ['SL', 'Wallet No', 'Amount', 'Employee ID', 'Name', 'Reference'],
            $items->values()->map(fn ($i, $k) => [$k + 1, $i->employee?->mobile_bank_no, $i->net_pay, $i->employee?->employee_code, $i->employee?->name, "Salary $m"])->all());
    }
}
