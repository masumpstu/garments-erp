<?php

namespace App\Http\Controllers\Payroll;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\IncrementItem;
use App\Models\IncrementRun;
use App\Services\SalaryService;
use Illuminate\Http\Request;

/** Yearly increment: % of basic for people with the minimum service. Approval writes new salary rows. */
class IncrementController extends Controller
{
    public function index()
    {
        return view('payroll.increments', ['runs' => IncrementRun::withCount('items')->withSum('items as old_total', 'old_gross')->withSum('items as new_total', 'new_gross')->orderByDesc('effective_from')->paginate(20)]);
    }

    public function store(Request $r)
    {
        $d = $r->validate([
            'effective_from' => 'required|date', 'percent' => 'required|numeric|min:0|max:100',
            'min_service_months' => 'required|integer|min:0|max:120', 'applies_to' => 'required|in:worker,staff,all',
        ]);
        $d['effective_from'] = \Carbon\Carbon::parse($d['effective_from'])->startOfMonth()->toDateString();
        $run = IncrementRun::create($d + ['status' => 'draft']);
        $this->generate($run);

        return redirect()->route('increments.show', $run)->with('ok', __('Increment list prepared.'));
    }

    protected function generate(IncrementRun $run): void
    {
        $run->items()->delete();
        $q = Employee::where('status', '!=', 'separated')->where('joining_date', '<', $run->effective_from->toDateString());
        if ($run->applies_to !== 'all') {
            $q->where('employee_type', $run->applies_to);
        }
        $q->chunkById(300, function ($emps) use ($run) {
            foreach ($emps as $e) {
                if ($e->serviceMonths($run->effective_from) < $run->min_service_months) {
                    continue;
                }
                $cur = $e->salaryOn($run->effective_from->copy()->subDay());
                if (! $cur) {
                    continue;
                }
                $inc = round($cur->basic * $run->percent / 100, 2);
                $p = SalaryService::incrementPreview($e, $inc, $run->effective_from->copy()->subDay());
                IncrementItem::create(['increment_run_id' => $run->id, 'employee_id' => $e->id, 'old_basic' => $cur->basic, 'new_basic' => $p['basic'], 'old_gross' => $cur->gross, 'new_gross' => $p['gross']]);
            }
        });
    }

    public function show(Request $r, IncrementRun $increment)
    {
        $items = $increment->items()->with('employee.designation', 'employee.line')->orderBy('employee_id');
        if ($r->input('format') === 'xlsx') {
            return \App\Support\Excel::download('increment-'.$increment->effective_from->format('Y-m').'.xlsx',
                ['ID', 'Name', 'Designation', 'Old basic', 'New basic', 'Old gross', 'New gross', 'Increase'],
                $items->get()->map(fn ($i) => [$i->employee?->employee_code, $i->employee?->name, $i->employee?->designation?->name, $i->old_basic, $i->new_basic, $i->old_gross, $i->new_gross, round($i->new_gross - $i->old_gross, 2)])->all());
        }

        return view('payroll.increment-show', ['run' => $increment, 'items' => $items->paginate(50), 'sum' => $increment->items()->selectRaw('count(*) c, sum(old_gross) o, sum(new_gross) n')->first()]);
    }

    public function regenerate(IncrementRun $increment)
    {
        abort_unless($increment->status === 'draft', 422);
        $this->generate($increment);

        return back()->with('ok', __('Recalculated.'));
    }

    public function approve(IncrementRun $increment)
    {
        abort_unless($increment->status === 'draft', 422);
        $date = $increment->effective_from->toDateString();
        foreach ($increment->items()->with('employee')->get() as $i) {
            if ($i->employee) {
                SalaryService::applyIncrement($i->employee, (float) $i->new_basic - (float) $i->old_basic, $date);
            }
        }
        $increment->update(['status' => 'approved']);

        return back()->with('ok', __('Increment applied from :d.', ['d' => fdate($date)]));
    }

    public function destroy(IncrementRun $increment)
    {
        abort_unless($increment->status === 'draft', 422);
        $increment->items()->delete();
        $increment->delete();

        return redirect()->route('increments.index')->with('ok', __('Deleted.'));
    }
}
