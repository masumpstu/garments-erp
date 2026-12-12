<?php

namespace App\Http\Controllers\Production;

use App\Http\Controllers\Controller;
use App\Models\HourlyOutput;
use App\Models\Line;
use App\Models\LinePlan;
use App\Models\ProductionEntry;
use App\Services\ProductionService as P;
use App\Support\Excel;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ProductionController extends Controller
{
    public function wip(Request $r)
    {
        $date = Carbon::parse($r->input('date', today()->toDateString()));
        $rows = P::lineDay($date, $r->integer('unit_id') ?: null);
        $wip = P::wip(P::runningOrders());
        $hours = range(1, (int) max(10, $rows->max(fn ($x) => (float) ($x->plan->working_hours ?? 0)) ?: 10));
        $chart = ['labels' => array_map(fn ($h) => __('Hour').' '.n($h), $hours),
            'target' => array_map(fn ($h) => $rows->sum('target_hour'), $hours),
            'actual' => array_map(fn ($h) => $rows->sum(fn ($x) => $x->by_hour[$h] ?? 0), $hours)];

        return view('production.wip', compact('date', 'rows', 'wip', 'chart'));
    }

    /** Mobile-friendly hourly output entry for one line. */
    public function hourly(Request $r)
    {
        $lines = Line::orderBy('name')->get();
        $lineId = $r->integer('line_id') ?: $lines->first()?->id;
        $date = Carbon::parse($r->input('date', today()->toDateString()));
        $plans = LinePlan::with('order.style')->where('line_id', $lineId)->whereDate('date', $date)->get();
        $outs = HourlyOutput::where('line_id', $lineId)->whereDate('date', $date)->get();
        $day = P::lineDay($date)->firstWhere('line.id', $lineId);

        return view('production.hourly', compact('lines', 'lineId', 'date', 'plans', 'outs', 'day'));
    }

    public function saveHourly(Request $r)
    {
        $d = $r->validate(['line_id' => 'required|integer', 'order_id' => 'required|integer', 'date' => 'required|date|before_or_equal:today',
            'hour' => 'required|integer|min:1|max:16', 'qty' => 'required|integer|min:0|max:5000', 'defect_qty' => 'nullable|integer|min:0']);
        HourlyOutput::updateOrCreate(['line_id' => $d['line_id'], 'order_id' => $d['order_id'], 'date' => $d['date'], 'hour' => $d['hour']],
            ['qty' => $d['qty'], 'defect_qty' => $d['defect_qty'] ?? 0, 'entered_by' => auth()->id()]);
        \App\Models\Order::where('id', $d['order_id'])->where('status', 'confirmed')->update(['status' => 'in_production']);

        return redirect()->route('production.hourly', ['line_id' => $d['line_id'], 'date' => $d['date']])
            ->with('ok', __('Hour :h saved: :q pcs', ['h' => n($d['hour']), 'q' => n($d['qty'])]));
    }

    /** Sewing input / finishing / ironing / packing entries. */
    public function entries(Request $r)
    {
        $q = ProductionEntry::with('order', 'line')->when($r->filled('stage'), fn ($q) => $q->where('stage', $r->stage))
            ->when($r->filled('order_id'), fn ($q) => $q->where('order_id', $r->order_id))
            ->when($r->filled('from'), fn ($q) => $q->whereDate('date', '>=', $r->from))->when($r->filled('to'), fn ($q) => $q->whereDate('date', '<=', $r->to));
        if ($r->input('export') === 'xlsx') {
            return Excel::download('production-entries.xlsx', ['Date', 'Stage', 'Order', 'Line', 'Qty', 'Note'],
                $q->orderBy('date')->get()->map(fn ($e) => [$e->date->toDateString(), $e->stage, $e->order?->po_no, $e->line?->name, $e->qty, $e->note])->all());
        }
        $totals = (clone $q)->selectRaw('stage, sum(qty) q')->groupBy('stage')->pluck('q', 'stage');

        return view('production.entries', ['rows' => $q->latest('date')->latest('id')->paginate(40)->withQueryString(), 'totals' => $totals]);
    }

    public function storeEntry(Request $r)
    {
        $d = $r->validate(['order_id' => 'required|integer', 'stage' => 'required|in:'.implode(',', array_keys(P::STAGES)), 'date' => 'required|date|before_or_equal:today',
            'line_id' => 'nullable|integer', 'qty' => 'required|integer|min:1', 'note' => 'nullable|max:190']);
        ProductionEntry::create($d);

        return back()->with('ok', __('Saved.'));
    }

    public function destroyEntry(ProductionEntry $entry)
    {
        $entry->delete();

        return back()->with('ok', __('Deleted.'));
    }
}
