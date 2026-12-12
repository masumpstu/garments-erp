<?php

namespace App\Http\Controllers\Attendance;

use App\Http\Controllers\Controller;
use App\Models\AttendanceDay;
use App\Models\RawPunch;
use App\Services\AttendanceService;
use App\Support\Excel;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    /** Shared employee filters for attendance lists. */
    public static function filter($q, Request $r)
    {
        foreach (['unit_id', 'line_id', 'department_id', 'section_id', 'designation_id'] as $f) {
            if ($r->filled($f)) {
                $q->whereHas('employee', fn ($e) => $e->where($f, $r->input($f)));
            }
        }
        if ($r->filled('q')) {
            $s = $r->input('q');
            $q->whereHas('employee', fn ($e) => $e->where(fn ($w) => $w->where('name', 'like', "%$s%")->orWhere('name_bn', 'like', "%$s%")->orWhere('employee_code', 'like', "%$s%")->orWhere('punch_card_no', $s)));
        }

        return $q;
    }

    public function index(Request $r)
    {
        $date = Carbon::parse($r->input('date', AttendanceDay::max('date') ?? today()));
        $base = static::filter(AttendanceDay::whereDate('date', $date), $r);
        $summary = (clone $base)->selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status');
        $flagged = (clone $base)->where('ot_flag', true)->count();
        $otMinutes = (clone $base)->sum('ot_minutes');
        $q = (clone $base)->with('employee.designation', 'employee.line', 'shift');
        if ($r->filled('status')) {
            $q->where('status', $r->input('status'));
        }
        if ($r->boolean('flagged')) {
            $q->where('ot_flag', true);
        }
        $q->orderBy(\App\Models\Employee::withoutGlobalScopes()->select('employee_code')->whereColumn('employees.id', 'attendance_days.employee_id'));

        if ($r->input('export') === 'xlsx') {
            return Excel::download('attendance-'.$date->toDateString().'.xlsx',
                [__('ID'), __('Name'), __('Designation'), __('Line'), __('Shift'), __('In'), __('Out'), __('Status'), __('Late (min)'), __('Worked (h)'), __('OT (h)'), __('OT flag')],
                $q->get()->map(fn ($d) => [$d->employee?->employee_code, $d->employee?->name, $d->employee?->designation?->name, $d->employee?->line?->name, $d->shift?->name,
                    $d->in_time?->format('H:i'), $d->out_time?->format('Y-m-d H:i'), $d->status, $d->late_minutes, round($d->worked_minutes / 60, 2), round($d->ot_minutes / 60, 2), $d->ot_flag_reason]));
        }

        return view('attendance.index', ['rows' => $q->paginate(50)->withQueryString(), 'date' => $date, 'summary' => $summary, 'flagged' => $flagged, 'otMinutes' => $otMinutes]);
    }

    public function importForm()
    {
        $recent = RawPunch::selectRaw('date(punch_time) d, count(*) c, sum(case when employee_id is null then 1 else 0 end) unknown')
            ->groupByRaw('date(punch_time)')->orderByDesc('d')->limit(10)->get();

        return view('attendance.import', compact('recent'));
    }

    public function import(Request $r)
    {
        $r->validate(['file' => 'required|file|mimes:csv,txt,xlsx|max:20480', 'process' => 'nullable|boolean']);
        $f = $r->file('file');
        $rows = Excel::read($f->getRealPath(), $f->getClientOriginalExtension());
        $records = [];
        foreach ($rows as $row) {
            $card = $row['card_no'] ?? $row['card'] ?? $row['user_id'] ?? $row['ac_no'] ?? $row['employee_code'] ?? $row['id'] ?? null;
            if (! $card) {
                continue;
            }
            $card = (string) $card;
            if (! empty($row['punch_time']) || ! empty($row['datetime']) || ! empty($row['time']) && ! empty($row['date']) && empty($row['in_time'])) {
                $t = $row['punch_time'] ?? $row['datetime'] ?? (static::d($row['date']).' '.static::t($row['time']));
                $records[] = ['card_no' => $card, 'time' => $t];

                continue;
            }
            // one row per day: date, in_time, out_time
            if (! empty($row['date'])) {
                $d = static::d($row['date']);
                foreach (['in_time', 'in', 'out_time', 'out'] as $k) {
                    if (! empty($row[$k])) {
                        $tm = static::t($row[$k]);
                        $dt = Carbon::parse($d.' '.$tm);
                        if (in_array($k, ['out_time', 'out']) && ! empty($row['in_time'] ?? $row['in'] ?? null) && $tm < static::t($row['in_time'] ?? $row['in'])) {
                            $dt->addDay(); // out after midnight
                        }
                        $records[] = ['card_no' => $card, 'time' => $dt->toDateTimeString()];
                    }
                }
            }
        }
        if (! $records) {
            return back()->with('err', __('No punches found. Check the column names in the template.'));
        }
        $res = AttendanceService::storePunches(company_id(), $records, null, 'import');
        $msg = __(':n punches saved, :d duplicates skipped.', ['n' => n($res['saved']), 'd' => n($res['duplicates'])]);
        if ($res['unknown_cards']) {
            $msg .= ' '.__('Unknown card numbers: :c', ['c' => implode(', ', array_slice($res['unknown_cards'], 0, 15))]);
        }
        if ($r->boolean('process', true) && $res['dates']) {
            sort($res['dates']);
            $n = (new AttendanceService)->process(reset($res['dates']), end($res['dates']));
            $msg .= ' '.__('Attendance processed: :n rows.', ['n' => n($n)]);
        }

        return redirect()->route('attendance.import')->with('ok', $msg);
    }

    protected static function d($v): string
    {
        return Carbon::parse(is_numeric($v) ? Carbon::create(1899, 12, 30)->addDays((int) $v) : $v)->toDateString();
    }

    protected static function t($v): string
    {
        if (is_numeric($v) && $v < 1) {
            $s = (int) round($v * 86400);

            return sprintf('%02d:%02d:%02d', intdiv($s, 3600), intdiv($s % 3600, 60), $s % 60);
        }

        return Carbon::parse((string) $v)->format('H:i:s');
    }

    public function template()
    {
        return Excel::download('attendance-import-template.xlsx', ['card_no', 'date', 'in_time', 'out_time'], [
            ['900001', today()->toDateString(), '07:55', '19:05'],
            ['900002', today()->toDateString(), '08:14', '17:02'],
        ]);
    }

    public function processForm()
    {
        return view('attendance.process');
    }

    public function process(Request $r)
    {
        $d = $r->validate(['from' => 'required|date', 'to' => 'required|date|after_or_equal:from']);
        if (Carbon::parse($d['from'])->diffInDays(Carbon::parse($d['to'])) > 62) {
            return back()->with('err', __('Process at most two months at a time.'));
        }
        $n = (new AttendanceService)->process($d['from'], $d['to']);

        return redirect()->route('attendance.index', ['date' => $d['to']])->with('ok', __('Attendance processed: :n rows.', ['n' => n($n)]));
    }

    /** Monthly job card of one employee (printable). */
    public function jobCard(Request $r)
    {
        $month = Carbon::parse(($r->input('month') ?: today()->format('Y-m')).'-01');
        $employee = $r->filled('employee_id') ? \App\Models\Employee::with('designation', 'line', 'department')->find($r->input('employee_id')) : null;
        $days = $employee ? AttendanceDay::where('employee_id', $employee->id)->whereBetween('date', [$month->toDateString(), $month->copy()->endOfMonth()->toDateString()])->orderBy('date')->get()->keyBy(fn ($d) => $d->date->toDateString()) : collect();

        return view('attendance.job-card', compact('month', 'employee', 'days'));
    }
}
