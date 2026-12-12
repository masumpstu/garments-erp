<?php

namespace App\Http\Controllers\Attendance;

use App\Http\Controllers\Controller;
use App\Models\OtApproval;
use App\Services\AttendanceService;
use Illuminate\Http\Request;

/** OT pre-approval: a line, department or person may work up to N hours OT on a date. */
class OtApprovalController extends Controller
{
    public function index(Request $r)
    {
        $q = OtApproval::with('line', 'department', 'employee')->orderByDesc('date');
        if ($r->filled('status')) {
            $q->where('status', $r->input('status'));
        }

        return view('attendance.ot-approvals', ['rows' => $q->paginate(30)->withQueryString()]);
    }

    public function store(Request $r)
    {
        $d = $r->validate([
            'date' => 'required|date', 'line_id' => 'nullable|integer', 'department_id' => 'nullable|integer', 'employee_id' => 'nullable|integer',
            'max_hours' => 'required|numeric|min:0.25|max:12', 'reason' => 'required|max:500',
        ]);
        if (! ($d['line_id'] ?? null) && ! ($d['department_id'] ?? null) && ! ($d['employee_id'] ?? null)) {
            return back()->withErrors(['line_id' => __('Choose a line, department or employee.')])->withInput();
        }
        OtApproval::create($d + ['status' => 'pending', 'requested_by' => auth()->id()]);

        return back()->with('ok', __('OT request saved.'));
    }

    public function decide(Request $r, OtApproval $otApproval)
    {
        abort_unless($otApproval->status === 'pending', 422);
        $status = $r->input('status') === 'approved' ? 'approved' : 'rejected';
        $otApproval->update(['status' => $status, 'approved_by' => auth()->id()]);
        if ($otApproval->date->lte(today())) {
            (new AttendanceService)->process($otApproval->date, $otApproval->date); // refresh flags
        }

        return back()->with('ok', label($status));
    }

    public function destroy(OtApproval $otApproval)
    {
        $otApproval->delete();

        return back()->with('ok', __('Deleted.'));
    }
}
