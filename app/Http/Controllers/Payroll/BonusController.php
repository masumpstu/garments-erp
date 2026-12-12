<?php

namespace App\Http\Controllers\Payroll;

use App\Http\Controllers\Controller;
use App\Models\BonusItem;
use App\Models\BonusRun;
use App\Models\Employee;
use App\Support\Excel;
use App\Support\Pdf;
use Illuminate\Http\Request;

/** Festival bonus: a % of basic or gross for people with the minimum service; optional pro-rata below it. */
class BonusController extends Controller
{
    public function index()
    {
        return view('payroll.bonus', ['runs' => BonusRun::withCount('items')->orderByDesc('festival_date')->paginate(20)]);
    }

    public function store(Request $r)
    {
        $d = $r->validate([
            'title' => 'required|max:120', 'festival_date' => 'required|date', 'basis' => 'required|in:basic,gross',
            'percent' => 'required|numeric|min:0|max:300', 'min_service_months' => 'required|integer|min:0|max:120',
        ]);
        $run = BonusRun::create($d + ['prorate_below' => $r->boolean('prorate_below'), 'status' => 'draft']);
        $this->generate($run);

        return redirect()->route('bonus.show', $run)->with('ok', __('Bonus list prepared.'));
    }

    public function generate(BonusRun $run): void
    {
        $run->items()->delete();
        $total = 0;
        Employee::where('status', '!=', 'separated')->where('joining_date', '<=', $run->festival_date->toDateString())
            ->with('salaries')->chunkById(300, function ($emps) use ($run, &$total) {
                foreach ($emps as $e) {
                    $months = $e->serviceMonths($run->festival_date);
                    $sal = $e->salaryOn($run->festival_date);
                    if (! $sal) {
                        continue;
                    }
                    $base = (float) ($run->basis === 'gross' ? $sal->gross : $sal->basic);
                    $pct = (float) $run->percent;
                    if ($months < $run->min_service_months) {
                        if (! $run->prorate_below || $months < 1) {
                            continue;
                        }
                        $pct = round($pct * $months / max(1, $run->min_service_months), 2);
                    }
                    $amount = round($base * $pct / 100);
                    BonusItem::create(['bonus_run_id' => $run->id, 'employee_id' => $e->id, 'service_months' => $months, 'base_amount' => $base, 'percent' => $pct, 'amount' => $amount]);
                    $total += $amount;
                }
            });
        $run->update(['total' => $total]);
    }

    public function show(Request $r, BonusRun $bonus)
    {
        $items = $bonus->items()->with('employee.designation', 'employee.line')
            ->when($r->filled('q'), fn ($q) => $q->whereHas('employee', fn ($e) => $e->where('name', 'like', '%'.$r->q.'%')->orWhere('employee_code', 'like', '%'.$r->q.'%')))
            ->orderBy('employee_id');
        if ($r->input('format') === 'xlsx') {
            return Excel::download('festival-bonus-'.$bonus->id.'.xlsx',
                ['ID', 'Name', 'Designation', 'Line', 'Service months', 'Base', '%', 'Amount', 'Payment', 'Account'],
                $items->get()->map(fn ($i) => [$i->employee?->employee_code, $i->employee?->name, $i->employee?->designation?->name, $i->employee?->line?->name, $i->service_months, $i->base_amount, $i->percent, $i->amount, $i->employee?->payment_method, $i->employee?->bank_account ?: $i->employee?->mobile_bank_no])->all());
        }
        if ($r->input('format') === 'pdf') {
            return Pdf::view('pdf.bonus-sheet', ['run' => $bonus, 'items' => $items->get()], 'festival-bonus-'.$bonus->id.'.pdf', 'L');
        }

        return view('payroll.bonus-show', ['run' => $bonus, 'items' => $items->paginate(50)->withQueryString()]);
    }

    public function regenerate(BonusRun $bonus)
    {
        abort_unless($bonus->status === 'draft', 422);
        $this->generate($bonus);

        return back()->with('ok', __('Recalculated.'));
    }

    public function approve(BonusRun $bonus)
    {
        abort_unless($bonus->status === 'draft', 422);
        $bonus->update(['status' => 'approved']);
        \App\Services\AccountingService::postBonus($bonus);

        return back()->with('ok', label('approved'));
    }

    public function destroy(BonusRun $bonus)
    {
        abort_unless($bonus->status === 'draft', 422);
        $bonus->items()->delete();
        $bonus->delete();

        return redirect()->route('bonus.index')->with('ok', __('Deleted.'));
    }
}
