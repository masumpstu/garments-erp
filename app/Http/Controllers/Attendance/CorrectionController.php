<?php

namespace App\Http\Controllers\Attendance;

use App\Http\Controllers\Controller;
use App\Models\AttendanceCorrection;
use App\Models\AttendanceDay;
use App\Models\Employee;
use App\Models\Holiday;
use App\Services\AttendanceService;
use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * Manual attendance changes never apply directly: they are requested with a
 * reason, approved by someone with attendance.approve, and both the old and
 * new values are kept (and written to the audit log).
 */
class CorrectionController extends Controller
{
    public function index(Request $r)
    {
        $q = AttendanceCorrection::with('employee')->latest();
        if ($r->filled('status')) {
            $q->where('status', $r->input('status'));
        }

        return view('attendance.corrections', ['rows' => $q->paginate(30)->withQueryString(), 'pending' => AttendanceCorrection::where('status', 'pending')->count()]);
    }

    public function create(Request $r)
    {
        $employee = $r->filled('employee_id') ? Employee::find($r->input('employee_id')) : null;
        $day = $employee && $r->filled('date') ? AttendanceDay::where('employee_id', $employee->id)->whereDate('date', $r->input('date'))->first() : null;

        return view('attendance.correction-form', compact('employee', 'day'));
    }

    public function store(Request $r)
    {
        $d = $r->validate([
            'employee_id' => 'required|exists:employees,id', 'date' => 'required|date|before_or_equal:today',
            'new_in' => 'nullable|date_format:H:i', 'new_out' => 'nullable|date_format:H:i', 'out_next_day' => 'nullable|boolean',
            'new_status' => 'nullable|in:'.implode(',', AttendanceService::STATUSES), 'reason' => 'required|min:5|max:1000',
        ]);
        $date = Carbon::parse($d['date']);
        $old = AttendanceDay::where('employee_id', $d['employee_id'])->whereDate('date', $date)->first();
        $out = $d['new_out'] ? $date->copy()->setTimeFromTimeString($d['new_out']) : null;
        if ($out && ($r->boolean('out_next_day') || ($d['new_in'] && $d['new_out'] < $d['new_in']))) {
            $out->addDay();
        }
        AttendanceCorrection::create([
            'employee_id' => $d['employee_id'], 'date' => $date->toDateString(),
            'new_in' => $d['new_in'] ? $date->copy()->setTimeFromTimeString($d['new_in']) : null, 'new_out' => $out,
            'new_status' => $d['new_status'] ?? null, 'reason' => $d['reason'],
            'old_values' => $old?->only(['in_time', 'out_time', 'status', 'late_minutes', 'worked_minutes', 'ot_minutes']),
            'status' => 'pending', 'requested_by' => auth()->id(),
        ]);

        return redirect()->route('attendance.corrections')->with('ok', __('Correction request saved. It changes attendance only after approval.'));
    }

    public function decide(Request $r, AttendanceCorrection $correction)
    {
        abort_unless($correction->status === 'pending', 422);
        if ($r->input('status') !== 'approved') {
            $correction->update(['status' => 'rejected', 'approved_by' => auth()->id(), 'approved_at' => now()]);

            return back()->with('ok', __('Correction rejected.'));
        }
        abort_if($correction->requested_by === auth()->id() && ! auth()->user()->isSuperAdmin(), 403, __('The person who requested a correction cannot approve it.'));
        $svc = new AttendanceService;
        $e = Employee::findOrFail($correction->employee_id);
        $date = $correction->date;
        $day = AttendanceDay::firstOrNew(['employee_id' => $e->id, 'date' => $date->toDateString()]);
        $shift = $svc->shiftFor($e, $date);
        $in = $correction->new_in ?? $day->in_time;
        $out = $correction->new_out ?? $day->out_time;
        $hol = Holiday::whereDate('date', $date)->first();
        $weekend = array_map('intval', explode(',', (string) setting('weekend_days', '5')));
        $isHoliday = $hol && $hol->type !== 'weekend_swap';
        $isWeekend = ! ($hol && $hol->type === 'weekend_swap') && in_array($date->dayOfWeek, $weekend, true);
        $res = $svc->evaluate($shift, $date, $in, $out, $isHoliday, $isWeekend, false, (bool) setting('weekend_work_as_ot'), (int) setting('ot_min_minutes', 0), (string) setting('night_allowance_after', '22:00'));
        $day->fill([
            'company_id' => $e->company_id, 'shift_id' => $shift?->id, 'in_time' => $in, 'out_time' => $out,
            'status' => $correction->new_status ?: $res['status'], 'late_minutes' => $res['late'], 'early_minutes' => $res['early'],
            'worked_minutes' => $res['worked'], 'ot_minutes' => $res['ot_minutes'], 'is_night' => $res['night'], 'manual' => true,
            'remarks' => 'Corrected #'.$correction->id.': '.\Str::limit($correction->reason, 150),
        ]);
        if ($res['ot_minutes'] > (float) setting('ot_daily_limit_hours', 2) * 60) {
            $day->ot_flag = true;
            $day->ot_flag_reason = 'daily>'.setting('ot_daily_limit_hours').'h (manual)';
        }
        $day->save();
        $correction->update(['status' => 'approved', 'approved_by' => auth()->id(), 'approved_at' => now()]);

        return back()->with('ok', __('Correction approved and applied.'));
    }
}
