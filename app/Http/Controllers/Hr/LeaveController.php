<?php

namespace App\Http\Controllers\Hr;

use App\Http\Controllers\Controller;
use App\Models\AttendanceDay;
use App\Models\Employee;
use App\Models\LeaveApplication;
use App\Models\LeaveEncashment;
use App\Models\LeaveType;
use App\Services\LeaveService;
use App\Services\SmsService;
use App\Support\Excel;
use Carbon\Carbon;
use Illuminate\Http\Request;

class LeaveController extends Controller
{
    public function index(Request $r)
    {
        $q = LeaveApplication::with('employee', 'leaveType')->latest('from_date')->latest('id');
        foreach (['status', 'leave_type_id', 'employee_id'] as $f) {
            if ($r->filled($f)) {
                $q->where($f, $r->$f);
            }
        }
        if ($r->filled('month')) {
            $m = Carbon::parse($r->month.'-01');
            $q->where('from_date', '<=', $m->copy()->endOfMonth())->where('to_date', '>=', $m);
        }

        return view('hr.leaves.index', ['rows' => $q->paginate(25)->withQueryString(), 'pending' => LeaveApplication::where('status', 'pending')->count()]);
    }

    public function create(Request $r)
    {
        $emp = $r->employee_id ? Employee::find($r->employee_id) : null;
        $balances = $emp ? LeaveType::all()->map(fn ($t) => ['type' => $t] + LeaveService::balance($emp, $t)) : collect();

        return view('hr.leaves.form', compact('emp', 'balances'));
    }

    /** Validate and create a leave application (used by HR and the worker self-service portal). */
    public static function apply(Employee $e, array $data, ?string $doc = null): LeaveApplication
    {
        $t = LeaveType::findOrFail($data['leave_type_id']);
        $from = Carbon::parse($data['from_date']);
        $to = Carbon::parse($data['to_date']);
        if ($to->lt($from)) {
            throw \Illuminate\Validation\ValidationException::withMessages(['to_date' => __('End date must be on or after the start date.')]);
        }
        $days = $from->diffInDays($to) + 1;
        $bal = LeaveService::balance($e, $t, $from->year, $from);
        $errors = [];
        if (! $bal['eligible']) {
            $errors[] = __('Not eligible for this leave yet (service length or gender rule).');
        }
        if ($t->max_per_application && $days > $t->max_per_application) {
            $errors[] = __('Maximum :n days at a time for this leave.', ['n' => n($t->max_per_application)]);
        }
        if ($days > $bal['balance']) {
            $errors[] = __('Not enough balance: :b days left.', ['b' => n($bal['balance'])]);
        }
        $overlap = LeaveApplication::withoutGlobalScopes()->where('employee_id', $e->id)->whereIn('status', ['pending', 'approved'])
            ->where('from_date', '<=', $to)->where('to_date', '>=', $from)->exists();
        if ($overlap) {
            $errors[] = __('Another leave application overlaps these dates.');
        }
        if ($errors) {
            throw \Illuminate\Validation\ValidationException::withMessages(['leave_type_id' => $errors]);
        }

        return LeaveApplication::create([
            'company_id' => $e->company_id, 'employee_id' => $e->id, 'leave_type_id' => $t->id, 'from_date' => $from, 'to_date' => $to,
            'days' => $days, 'reason' => $data['reason'] ?? null, 'document' => $doc, 'status' => 'pending', 'applied_by' => auth()->id(),
        ]);
    }

    public function store(Request $r)
    {
        $data = $r->validate(['employee_id' => 'required|exists:employees,id', 'leave_type_id' => 'required|exists:leave_types,id', 'from_date' => 'required|date', 'to_date' => 'required|date', 'reason' => 'nullable|max:1000', 'document' => 'nullable|file|max:4096']);
        $doc = $r->hasFile('document') ? $r->file('document')->store('leave-docs', 'public') : null;
        static::apply(Employee::findOrFail($data['employee_id']), $data, $doc);

        return redirect()->route('leaves.index')->with('ok', __('Leave application saved.'));
    }

    public function decide(Request $r, LeaveApplication $leave)
    {
        $status = $r->input('status') === 'approved' ? 'approved' : 'rejected';
        abort_unless($leave->status === 'pending', 422);
        $leave->update(['status' => $status, 'approved_by' => auth()->id(), 'approved_at' => now()]);
        if ($status === 'approved') {
            // mark already-processed attendance days inside the leave as leave
            AttendanceDay::where('employee_id', $leave->employee_id)->whereBetween('date', [$leave->from_date->toDateString(), $leave->to_date->toDateString()])
                ->whereIn('status', ['absent'])->update(['status' => 'leave', 'remarks' => $leave->leaveType?->code]);
        }
        if (setting('sms_on_leave')) {
            $e = $leave->employee;
            SmsService::send($e?->phone, SmsService::template('leave', ['name' => $e?->name_bn ?: $e?->name, 'type' => $leave->leaveType?->name_bn ?: $leave->leaveType?->name, 'from' => bn_digits($leave->from_date->format('d/m')), 'to' => bn_digits($leave->to_date->format('d/m')), 'status' => $status === 'approved' ? 'অনুমোদিত' : 'বাতিল']));
        }

        return back()->with('ok', $status === 'approved' ? __('Leave approved.') : __('Leave rejected.'));
    }

    public function destroy(LeaveApplication $leave)
    {
        abort_if($leave->status === 'approved' && ! can('leave.approve'), 403);
        $leave->delete();

        return back()->with('ok', __('Deleted.'));
    }

    public function balances(Request $r)
    {
        $types = LeaveType::all();
        $year = (int) $r->get('year', now()->year);
        $q = EmployeeController::filtered($r);
        if ($r->get('export')) {
            $rows = $q->get()->map(function ($e) use ($types, $year) {
                $row = [$e->employee_code, $e->name];
                foreach ($types as $t) {
                    $b = LeaveService::balance($e, $t, $year);
                    array_push($row, $b['entitled'], $b['used'], $b['balance']);
                }

                return $row;
            });
            $head = ['ID', 'Name'];
            foreach ($types as $t) {
                array_push($head, $t->code.' entitled', $t->code.' used', $t->code.' balance');
            }

            return Excel::download('leave-balance-'.$year, $head, $rows, 'xlsx');
        }
        $rows = $q->paginate(30)->withQueryString();
        $data = $rows->getCollection()->map(fn ($e) => ['e' => $e, 'b' => $types->mapWithKeys(fn ($t) => [$t->id => LeaveService::balance($e, $t, $year)])]);

        return view('hr.leaves.balances', compact('rows', 'data', 'types', 'year'));
    }

    public function encashments(Request $r)
    {
        return view('hr.leaves.encashments', ['rows' => LeaveEncashment::with('employee')->latest('id')->paginate(30)]);
    }

    /** Create earned-leave encashment entries for everyone with EL balance above a minimum. */
    public function generateEncashment(Request $r)
    {
        $data = $r->validate(['year' => 'required|integer', 'min_days' => 'required|numeric|min:0', 'pct' => 'required|numeric|between:1,100', 'pay_month' => 'required|date_format:Y-m']);
        $t = LeaveType::where('is_earned', true)->where('encashable', true)->first();
        if (! $t) {
            return back()->with('err', __('No encashable earned leave type is set up.'));
        }
        $n = 0;
        foreach (Employee::active()->get() as $e) {
            if (LeaveEncashment::where('employee_id', $e->id)->where('year', $data['year'])->exists()) {
                continue;
            }
            $bal = LeaveService::balance($e, $t, (int) $data['year'], Carbon::create($data['year'], 12, 31)->min(now()));
            if (! $bal['eligible'] || $bal['balance'] < $data['min_days']) {
                continue;
            }
            $days = floor($bal['balance'] * $data['pct'] / 100);
            $sal = $e->currentSalary();
            if (! $sal || $days <= 0) {
                continue;
            }
            $rate = round((setting('el_encash_basis') === 'basic' ? $sal->basic : $sal->gross) / 30, 2);
            LeaveEncashment::create(['employee_id' => $e->id, 'year' => $data['year'], 'days' => $days, 'rate' => $rate, 'amount' => round($days * $rate, 2), 'status' => 'pending', 'pay_month' => $data['pay_month'].'-01']);
            $n++;
        }

        return back()->with('ok', __(':n encashment entries created. Approve them to pay with that month\'s salary.', ['n' => n($n)]));
    }

    public function decideEncashment(Request $r)
    {
        $ids = (array) $r->input('ids', []);
        $status = $r->input('status') === 'approved' ? 'approved' : 'rejected';
        LeaveEncashment::whereIn('id', $ids)->where('status', 'pending')->update(['status' => $status]);

        return back()->with('ok', __('Updated.'));
    }
}
