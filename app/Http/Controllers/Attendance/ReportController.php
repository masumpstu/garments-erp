<?php

namespace App\Http\Controllers\Attendance;

use App\Http\Controllers\Controller;
use App\Models\AttendanceDay;
use App\Models\Employee;
use App\Models\Line;
use App\Models\RawPunch;
use App\Services\AttendanceService;
use App\Support\Excel;
use Carbon\Carbon;
use Illuminate\Http\Request;

/** Printable attendance reports (also exported to Excel). */
class ReportController extends Controller
{
    public const TYPES = [
        'daily' => ['Daily attendance register', 'date'],
        'line' => ['Line-wise attendance', 'date'],
        'ot' => ['OT log', 'range'],
        'late' => ['Late report', 'range'],
        'absent' => ['Absent report', 'range'],
        'monthly' => ['Monthly attendance summary', 'month'],
        'gate' => ['Gate in / out log', 'date'],
    ];

    public function index()
    {
        return view('attendance.reports');
    }

    public function show(Request $r, string $type)
    {
        abort_unless(isset(self::TYPES[$type]), 404);
        [$title, $period] = self::TYPES[$type];
        $date = Carbon::parse($r->input('date', today()));
        $from = Carbon::parse($r->input('from', today()->startOfMonth()));
        $to = Carbon::parse($r->input('to', today()));
        $month = Carbon::parse(($r->input('month') ?: today()->format('Y-m')).'-01');
        [$headers, $rows, $foot] = $this->{'build'.ucfirst($type)}($r, $date, $from, $to, $month);
        $sub = match ($period) {
            'date' => fdate($date),
            'range' => fdate($from).' – '.fdate($to),
            'month' => fmonth($month),
        };
        if ($r->input('export') === 'xlsx') {
            return Excel::download($type.'-report.xlsx', $headers, array_merge($rows, $foot ? [$foot] : []));
        }

        return view('attendance.report', ['type' => $type, 'title' => __($title), 'period' => $period, 'sub' => $sub, 'headers' => $headers, 'rows' => $rows, 'foot' => $foot,
            'date' => $date, 'from' => $from, 'to' => $to, 'month' => $month]);
    }

    protected function days(Request $r)
    {
        return AttendanceController::filter(AttendanceDay::query(), $r)->with('employee.designation', 'employee.line');
    }

    protected function buildDaily(Request $r, Carbon $date): array
    {
        $rows = $this->days($r)->whereDate('date', $date)->get()
            ->sortBy(fn ($d) => ($d->employee?->line?->name ?? 'zz').$d->employee?->employee_code)
            ->map(fn ($d) => [$d->employee?->employee_code, localized_name($d->employee), localized_name($d->employee?->designation), $d->employee?->line?->name,
                $d->in_time ? ftime($d->in_time) : '', $d->out_time ? ftime($d->out_time) : '', label($d->status), $d->late_minutes ? n($d->late_minutes) : '', hm($d->ot_minutes), $d->ot_flag ? '⚑ '.$d->ot_flag_reason : '', ''])->values()->all();

        return [[__('ID'), __('Name'), __('Designation'), __('Line'), __('In'), __('Out'), __('Status'), __('Late (min)'), __('OT'), __('OT flag'), __('Signature')], $rows, null];
    }

    protected function buildLine(Request $r, Carbon $date): array
    {
        $days = AttendanceDay::whereDate('date', $date)->with('employee:id,line_id,section_id')->get();
        $rows = [];
        $tot = array_fill(0, 7, 0);
        $groups = $days->groupBy(fn ($d) => $d->employee?->line_id ?: 0);
        $lines = Line::pluck('name', 'id');
        foreach ($groups->sortKeys() as $lineId => $g) {
            $c = $g->countBy('status');
            $present = $g->whereIn('status', AttendanceService::WORKED)->count();
            $vals = [$g->count(), $present, (int) ($c['late'] ?? 0), (int) ($c['absent'] ?? 0), (int) ($c['leave'] ?? 0), (int) $g->sum('ot_minutes'), $g->where('ot_flag', true)->count()];
            foreach ($vals as $i => $v) {
                $tot[$i] += $v;
            }
            $rows[] = [$lineId ? ($lines[$lineId] ?? '#'.$lineId) : __('No line (support staff)'), n($vals[0]), n($vals[1]), n($vals[2]), n($vals[3]), n($vals[4]),
                $vals[0] ? n(round($vals[1] / $vals[0] * 100, 1), 1).'%' : '', hm($vals[5]), n($vals[6])];
        }
        $foot = [__('Total'), n($tot[0]), n($tot[1]), n($tot[2]), n($tot[3]), n($tot[4]), $tot[0] ? n(round($tot[1] / $tot[0] * 100, 1), 1).'%' : '', hm($tot[5]), n($tot[6])];

        return [[__('Line'), __('Manpower'), __('Present'), __('Late'), __('Absent'), __('Leave'), __('Attendance %'), __('OT hours'), __('OT flags')], $rows, $foot];
    }

    protected function buildOt(Request $r, Carbon $date, Carbon $from, Carbon $to): array
    {
        $q = $this->days($r)->whereBetween('date', [$from->toDateString(), $to->toDateString()])->where('ot_minutes', '>', 0);
        if ($r->boolean('flagged')) {
            $q->where('ot_flag', true);
        }
        $list = $q->orderBy('date')->get();
        $rows = $list->map(fn ($d) => [fdate($d->date), $d->employee?->employee_code, localized_name($d->employee), $d->employee?->line?->name,
            $d->in_time ? ftime($d->in_time) : '', $d->out_time ? fdate($d->out_time, 'd M').' '.ftime($d->out_time) : '', hm($d->ot_minutes), $d->ot_flag ? '⚑ '.$d->ot_flag_reason : ''])->all();

        return [[__('Date'), __('ID'), __('Name'), __('Line'), __('In'), __('Out'), __('OT (actual)'), __('Red flag')], $rows,
            [__('Total'), '', n($list->pluck('employee_id')->unique()->count()).' '.__('persons'), '', '', '', hm((int) $list->sum('ot_minutes')), n($list->where('ot_flag', true)->count())]];
    }

    protected function buildLate(Request $r, Carbon $date, Carbon $from, Carbon $to): array
    {
        $list = $this->days($r)->whereBetween('date', [$from->toDateString(), $to->toDateString()])->where('late_minutes', '>', 0)->orderBy('date')->get();
        $rows = $list->map(fn ($d) => [fdate($d->date), $d->employee?->employee_code, localized_name($d->employee), $d->employee?->line?->name, ftime($d->in_time), n($d->late_minutes)])->all();

        return [[__('Date'), __('ID'), __('Name'), __('Line'), __('In'), __('Late (min)')], $rows, [__('Total'), '', '', '', '', n($list->count()).' '.__('times')]];
    }

    protected function buildAbsent(Request $r, Carbon $date, Carbon $from, Carbon $to): array
    {
        $list = $this->days($r)->whereBetween('date', [$from->toDateString(), $to->toDateString()])->where('status', 'absent')->get()->groupBy('employee_id');
        $rows = $list->map(fn ($g) => [$g->first()->employee?->employee_code, localized_name($g->first()->employee), $g->first()->employee?->line?->name, n($g->count()),
            $g->sortBy('date')->map(fn ($d) => bn_digits($d->date->format('d')))->implode(', '), $g->first()->employee?->phone])->sortByDesc(fn ($x) => $x[3])->values()->all();

        return [[__('ID'), __('Name'), __('Line'), __('Absent days'), __('Dates'), __('Phone')], $rows, null];
    }

    protected function buildMonthly(Request $r, Carbon $date, Carbon $from, Carbon $to, Carbon $month): array
    {
        $list = $this->days($r)->whereBetween('date', [$month->toDateString(), $month->copy()->endOfMonth()->toDateString()])->get()->groupBy('employee_id');
        $rows = $list->map(function ($g) {
            $e = $g->first()->employee;
            $c = $g->countBy('status');

            return [$e?->employee_code, localized_name($e), $e?->line?->name, n($g->whereIn('status', AttendanceService::WORKED)->count()), n($c['late'] ?? 0), n($c['absent'] ?? 0),
                n($c['leave'] ?? 0), n(($c['weekend'] ?? 0) + ($c['holiday'] ?? 0)), hm((int) $g->sum('ot_minutes')), n($g->where('ot_flag', true)->count())];
        })->sortBy(fn ($x) => $x[0])->values()->all();

        return [[__('ID'), __('Name'), __('Line'), __('Present'), __('Late'), __('Absent'), __('Leave'), __('Holiday'), __('OT hours'), __('OT flags')], $rows, null];
    }

    protected function buildGate(Request $r, Carbon $date): array
    {
        $list = RawPunch::with('device', 'employee')->whereBetween('punch_time', [$date->copy()->startOfDay(), $date->copy()->endOfDay()])
            ->where(fn ($q) => $q->where('direction', 'gate')->orWhereHas('device', fn ($d) => $d->where('type', 'gate')))->orderBy('punch_time')->get();
        $rows = $list->map(fn ($p) => [ftime($p->punch_time), $p->card_no, localized_name($p->employee), $p->device?->name ?? $p->source])->all();

        return [[__('Time'), __('Card no.'), __('Name'), __('Gate / device')], $rows, null];
    }
}
