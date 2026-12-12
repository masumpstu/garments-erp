<?php

namespace App\Http\Controllers\Attendance;

use App\Http\Controllers\Controller;
use App\Models\Roster;
use Carbon\Carbon;
use Illuminate\Http\Request;

/** Shift roster: assign a shift to a line or to people, optionally rotating between two shifts. */
class RosterController extends Controller
{
    public function index(Request $r)
    {
        $q = Roster::with('shift', 'line', 'employee')->orderByDesc('from_date');
        if ($r->filled('line_id')) {
            $q->where('line_id', $r->input('line_id'));
        }

        return view('attendance.rosters', ['rows' => $q->paginate(30)->withQueryString()]);
    }

    public function store(Request $r)
    {
        $d = $r->validate([
            'target' => 'required|in:line,employees', 'line_id' => 'required_if:target,line|nullable|integer', 'employee_ids' => 'required_if:target,employees|array',
            'shift_id' => 'required|integer', 'rotate_shift_id' => 'nullable|integer|different:shift_id', 'rotate_days' => 'nullable|integer|min:1|max:31',
            'from_date' => 'required|date', 'to_date' => 'required|date|after_or_equal:from_date', 'note' => 'nullable|max:190',
        ]);
        $from = Carbon::parse($d['from_date']);
        $to = Carbon::parse($d['to_date']);
        abort_if($from->diffInDays($to) > 366, 422);
        $targets = $d['target'] === 'line' ? [['line_id' => $d['line_id'], 'employee_id' => null]] : array_map(fn ($id) => ['line_id' => null, 'employee_id' => (int) $id], $d['employee_ids']);
        $periods = [];
        if (! empty($d['rotate_shift_id']) && ! empty($d['rotate_days'])) {
            $cur = $from->copy();
            $i = 0;
            while ($cur->lte($to)) {
                $end = $cur->copy()->addDays($d['rotate_days'] - 1)->min($to);
                $periods[] = [$cur->copy(), $end, $i % 2 ? $d['rotate_shift_id'] : $d['shift_id']];
                $cur = $end->addDay();
                $i++;
            }
        } else {
            $periods[] = [$from, $to, $d['shift_id']];
        }
        $n = 0;
        foreach ($targets as $t) {
            foreach ($periods as [$a, $b, $shift]) {
                Roster::create($t + ['shift_id' => $shift, 'from_date' => $a->toDateString(), 'to_date' => $b->toDateString(), 'note' => $d['note'] ?? null]);
                $n++;
            }
        }

        return back()->with('ok', __(':n roster entries saved. Re-process attendance for past dates.', ['n' => n($n)]));
    }

    public function destroy(Roster $roster)
    {
        $roster->delete();

        return back()->with('ok', __('Deleted.'));
    }
}
