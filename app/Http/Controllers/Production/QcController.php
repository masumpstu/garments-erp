<?php

namespace App\Http\Controllers\Production;

use App\Http\Controllers\Controller;
use App\Models\DefectType;
use App\Models\FinalInspection;
use App\Models\QcInspection;
use App\Services\ProductionService as P;
use Carbon\Carbon;
use Illuminate\Http\Request;

class QcController extends Controller
{
    public function index(Request $r)
    {
        $from = Carbon::parse($r->input('from', today()->subDays(6)->toDateString()));
        $to = Carbon::parse($r->input('to', today()->toDateString()));
        $q = QcInspection::with('line', 'order')->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->when($r->filled('line_id'), fn ($q) => $q->where('line_id', $r->line_id))->when($r->filled('type'), fn ($q) => $q->where('type', $r->type));
        $all = (clone $q)->get();
        $types = DefectType::orderBy('severity')->orderBy('name')->get();
        $pareto = collect();
        foreach ($all as $i) {
            foreach ((array) $i->defects as $id => $c) {
                $pareto[$id] = ($pareto[$id] ?? 0) + (int) $c;
            }
        }
        $pareto = $pareto->sortDesc()->take(8)->mapWithKeys(fn ($c, $id) => [localized_name($types->firstWhere('id', $id)) ?: '#'.$id => $c]);
        $byLine = $all->groupBy(fn ($i) => $i->line?->name ?? '—')->map(fn ($g) => (object) ['checked' => $g->sum('checked_qty'), 'defects' => $g->sum('defect_qty'),
            'rework' => $g->sum('rework_qty'), 'reject' => $g->sum('reject_qty'), 'dhu' => P::dhu($g->sum('defect_qty'), $g->sum('checked_qty'))])->sortKeys();

        return view('production.qc', ['rows' => $q->latest('date')->latest('id')->paginate(30)->withQueryString(), 'types' => $types, 'pareto' => $pareto, 'byLine' => $byLine,
            'from' => $from, 'to' => $to, 'dhu' => P::dhu($all->sum('defect_qty'), $all->sum('checked_qty')), 'checked' => $all->sum('checked_qty')]);
    }

    public function store(Request $r)
    {
        $d = $r->validate(['type' => 'required|in:inline,endline', 'line_id' => 'required|integer', 'order_id' => 'required|integer', 'date' => 'required|date|before_or_equal:today',
            'hour' => 'nullable|integer|min:1|max:16', 'checked_qty' => 'required|integer|min:1', 'rework_qty' => 'nullable|integer|min:0', 'reject_qty' => 'nullable|integer|min:0',
            'defects' => 'array', 'defects.*' => 'nullable|integer|min:0']);
        $def = array_filter(array_map('intval', $d['defects'] ?? []));
        QcInspection::create(['type' => $d['type'], 'line_id' => $d['line_id'], 'order_id' => $d['order_id'], 'date' => $d['date'], 'hour' => $d['hour'] ?? null,
            'checked_qty' => $d['checked_qty'], 'defect_qty' => array_sum($def), 'rework_qty' => $d['rework_qty'] ?? 0, 'reject_qty' => $d['reject_qty'] ?? 0,
            'defects' => $def, 'inspector_id' => auth()->id()]);

        return back()->with('ok', __('Saved. DHU :d%', ['d' => n(P::dhu(array_sum($def), (int) $d['checked_qty']), 2)]));
    }

    public function destroy(QcInspection $inspection)
    {
        $inspection->delete();

        return back()->with('ok', __('Deleted.'));
    }

    // ------------------------------------------------ final inspection (AQL)

    public function finals()
    {
        return view('production.finals', ['rows' => FinalInspection::with('order.style', 'order.buyer')->latest('date')->latest('id')->paginate(30)]);
    }

    public function storeFinal(Request $r)
    {
        $d = $r->validate(['order_id' => 'required|integer', 'date' => 'required|date', 'lot_qty' => 'required|integer|min:2', 'aql' => 'required|in:'.implode(',', array_keys(P::AQL_ACCEPT)),
            'found_critical' => 'required|integer|min:0', 'found_major' => 'required|integer|min:0', 'found_minor' => 'required|integer|min:0', 'inspector' => 'nullable|max:100', 'remarks' => 'nullable|max:1000']);
        $p = P::aqlResult((int) $d['lot_qty'], $d['aql'], (int) $d['found_critical'], (int) $d['found_major'], (int) $d['found_minor']);
        $f = FinalInspection::create($d + ['sample_size' => $p['sample'], 'accept_no' => $p['accept'], 'reject_no' => $p['reject'], 'result' => $p['result']]);

        return redirect()->route('final-inspections.show', $f)->with('ok', __('Result: :r', ['r' => label($p['result'])]));
    }

    public function showFinal(FinalInspection $inspection)
    {
        $inspection->load('order.style', 'order.buyer');

        return view('production.final-show', ['f' => $inspection, 'plan' => P::aqlPlan((int) $inspection->lot_qty, number_format((float) $inspection->aql, 1))]);
    }

    public function aqlPlan(Request $r)
    {
        return response()->json(P::aqlPlan(max(2, $r->integer('lot')), $r->input('aql', '2.5')));
    }
}
