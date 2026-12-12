<?php

namespace App\Http\Controllers\Hr;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\Separation;
use App\Services\SettlementService;
use App\Support\Letters;
use App\Support\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SeparationController extends Controller
{
    public const TYPES = ['resignation', 'termination', 'discharge', 'dismissal', 'retirement', 'death'];

    public function index(Request $r)
    {
        $q = Separation::with('employee.designation')->latest('last_working_date');
        foreach (['type', 'status'] as $f) {
            if ($r->filled($f)) {
                $q->where($f, $r->$f);
            }
        }
        $retiring = Employee::active()->whereNotNull('dob')->where('dob', '<=', now()->subYears((int) setting('retirement_age', 60))->addMonths(2))->limit(20)->get();

        return view('hr.separations.index', ['rows' => $q->paginate(25)->withQueryString(), 'retiring' => $retiring]);
    }

    public function create(Request $r)
    {
        $emp = $r->employee_id ? Employee::find($r->employee_id) : null;
        $preview = null;
        if ($emp && $r->filled(['type', 'last_working_date'])) {
            $s = new Separation(['employee_id' => $emp->id, 'type' => $r->type, 'notice_date' => $r->notice_date ?: now(), 'last_working_date' => $r->last_working_date, 'notice_given_days' => (int) $r->notice_given_days]);
            $preview = SettlementService::calculate($s);
        }

        return view('hr.separations.form', compact('emp', 'preview'));
    }

    public function store(Request $r)
    {
        $data = $r->validate(['employee_id' => 'required|exists:employees,id', 'type' => 'required|in:'.implode(',', self::TYPES), 'notice_date' => 'required|date', 'last_working_date' => 'required|date|after_or_equal:notice_date', 'notice_given_days' => 'nullable|integer|min:0', 'reason' => 'nullable|max:2000']);
        $s = new Separation($data + ['status' => 'pending']);
        $calc = SettlementService::calculate($s);
        $s->settlement = $calc;
        $s->total_payable = $calc['net'];
        $s->save();

        return redirect()->route('separations.show', $s)->with('ok', __('Separation saved. Review the settlement and approve.'));
    }

    public function show(Separation $separation)
    {
        $separation->load('employee.designation', 'employee.department');

        return view('hr.separations.show', ['s' => $separation]);
    }

    public function recalculate(Separation $separation)
    {
        abort_unless($separation->status === 'pending', 422);
        $calc = SettlementService::calculate($separation);
        $separation->update(['settlement' => $calc, 'total_payable' => $calc['net']]);

        return back()->with('ok', __('Recalculated.'));
    }

    public function approve(Separation $separation)
    {
        abort_unless($separation->status === 'pending', 422);
        DB::transaction(function () use ($separation) {
            $separation->update(['status' => 'approved', 'approved_by' => auth()->id()]);
            Employee::whereKey($separation->employee_id)->update(['status' => 'separated', 'separated_at' => $separation->last_working_date]);
            \App\Models\User::where('employee_id', $separation->employee_id)->update(['is_active' => false]);
        });

        return back()->with('ok', __('Approved. The employee is now marked as separated.'));
    }

    public function destroy(Separation $separation)
    {
        abort_if($separation->status === 'approved', 422);
        $separation->delete();

        return redirect()->route('separations.index')->with('ok', __('Deleted.'));
    }

    public function pdf(Separation $separation)
    {
        $e = Employee::with('designation', 'department', 'line')->findOrFail($separation->employee_id);

        return Pdf::view('pdf.settlement', ['s' => $separation, 'e' => $e, 'c' => $separation->settlement], 'settlement-'.$e->employee_code);
    }
}
