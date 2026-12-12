<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Hr\LeaveController;
use App\Models\AttendanceDay;
use App\Models\Employee;
use App\Models\LeaveApplication;
use App\Models\LeaveType;
use App\Models\PayrollItem;
use App\Services\LeaveService;
use App\Support\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * The worker's own corner: profile, attendance and OT for a month, payslips of approved payrolls,
 * leave balance and leave application. A user only ever sees the employee record linked to their login.
 */
class SelfServiceController extends Controller
{
    protected function me(): ?Employee
    {
        $u = auth()->user();

        return $u->employee_id ? Employee::withoutGlobalScopes()->with('department', 'designation', 'line', 'wageGrade', 'factory', 'unit')->find($u->employee_id) : null;
    }

    public function home(Request $r)
    {
        $e = $this->me();
        if (! $e) {
            return view('my.home', ['e' => null]);
        }
        $month = $r->input('month') && preg_match('/^\d{4}-\d{2}$/', $r->input('month')) ? Carbon::parse($r->input('month').'-01') : today()->startOfMonth();
        $days = AttendanceDay::withoutGlobalScopes()->where('employee_id', $e->id)
            ->whereBetween('date', [$month->toDateString(), $month->copy()->endOfMonth()->toDateString()])->orderBy('date')->get();
        $sum = ['present' => $days->whereIn('status', ['present', 'late', 'half_day', 'weekend_work', 'holiday_work'])->count(), 'late' => $days->where('status', 'late')->count(),
            'absent' => $days->where('status', 'absent')->count(), 'leave' => $days->where('status', 'leave')->count(), 'ot' => round($days->sum('ot_minutes') / 60, 1)];
        $types = LeaveType::withoutGlobalScopes()->where('company_id', $e->company_id)->orderBy('id')->get();
        $balances = $types->map(fn ($t) => ['type' => $t] + LeaveService::balance($e, $t))->filter(fn ($b) => $b['eligible'] || $b['used'] > 0);
        $leaves = LeaveApplication::withoutGlobalScopes()->with('leaveType')->where('employee_id', $e->id)->latest('from_date')->limit(10)->get();
        $slips = PayrollItem::with('run')->where('employee_id', $e->id)->whereHas('run', fn ($q) => $q->whereIn('status', ['approved', 'locked']))
            ->get()->sortByDesc(fn ($i) => $i->run->month)->take(12)->values();
        $salary = $e->currentSalary();

        return view('my.home', compact('e', 'month', 'days', 'sum', 'types', 'balances', 'leaves', 'slips', 'salary'));
    }

    public function payslip(PayrollItem $item)
    {
        $e = $this->me();
        abort_unless($e && $item->employee_id === $e->id && in_array($item->run?->status, ['approved', 'locked'], true), 404);
        $item->load('employee.designation', 'employee.line', 'employee.department');

        return Pdf::view('pdf.payslips', ['run' => $item->run, 'items' => collect([$item])], 'payslip-'.$item->run->month->format('Y-m').'.pdf');
    }

    public function leave(Request $r)
    {
        $e = $this->me();
        abort_unless($e, 404);
        $data = $r->validate(['leave_type_id' => 'required|integer', 'from_date' => 'required|date', 'to_date' => 'required|date', 'reason' => 'nullable|max:1000', 'document' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:4096']);
        abort_unless(LeaveType::withoutGlobalScopes()->where('company_id', $e->company_id)->whereKey($data['leave_type_id'])->exists(), 422);
        $doc = $r->hasFile('document') ? $r->file('document')->store('leave-docs', 'public') : null;
        LeaveController::apply($e, $data, $doc);

        return redirect()->route('my.home')->with('ok', __('Your leave application has been sent for approval.'));
    }
}
