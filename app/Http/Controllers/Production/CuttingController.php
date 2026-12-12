<?php

namespace App\Http\Controllers\Production;

use App\Http\Controllers\Controller;
use App\Models\Bundle;
use App\Models\Cutting;
use App\Models\Order;
use App\Models\ProductionEntry;
use App\Services\MerchandisingService;
use App\Services\ProductionService as P;
use Illuminate\Http\Request;

class CuttingController extends Controller
{
    public function index(Request $r)
    {
        $rows = Cutting::with('order.style')->withCount('bundles')->when($r->filled('order_id'), fn ($q) => $q->where('order_id', $r->order_id))
            ->latest('date')->latest('id')->paginate(30)->withQueryString();

        return view('production.cuttings.index', ['rows' => $rows]);
    }

    public function create(Request $r)
    {
        $order = $r->filled('order_id') ? Order::with('breakdowns')->find($r->order_id) : null;

        return view('production.cuttings.form', ['order' => $order, 'sizes' => $order ? $order->breakdowns->pluck('size')->unique()->values() : collect(),
            'colors' => $order ? $order->breakdowns->pluck('color')->unique()->values() : collect(),
            'nextLay' => $order ? (int) Cutting::where('order_id', $order->id)->max('lay_no') + 1 : 1]);
    }

    public function store(Request $r)
    {
        $d = $r->validate(['order_id' => 'required|integer', 'date' => 'required|date|before_or_equal:today', 'color' => 'required|max:60', 'lay_no' => 'required|integer|min:1',
            'marker_length' => 'nullable|numeric|min:0', 'plies' => 'required|integer|min:1|max:500', 'bundle_size' => 'required|integer|min:1|max:100',
            'ratio' => 'required|array', 'ratio.*' => 'nullable|integer|min:0|max:20']);
        $d['ratio'] = array_filter(array_map('intval', $d['ratio']));
        abort_if(empty($d['ratio']), 422, __('Enter the size ratio.'));
        $c = Cutting::create($d + ['cutting_no' => \App\Services\InventoryService::nextNo(Cutting::class, 'cutting_no', 'CUT'), 'total_qty' => 0]);
        P::makeBundles($c);

        return redirect()->route('cuttings.show', $c)->with('ok', __(':n pcs cut in :b bundles.', ['n' => n($c->fresh()->total_qty), 'b' => n($c->bundles()->count())]));
    }

    public function show(Cutting $cutting)
    {
        $cutting->load('order.style', 'bundles');

        return view('production.cuttings.show', ['c' => $cutting, 'cut' => Cutting::where('order_id', $cutting->order_id)->sum('total_qty')]);
    }

    public function cards(Cutting $cutting)
    {
        return view('production.cuttings.cards', ['c' => $cutting->load('order.style', 'order.buyer', 'bundles')]);
    }

    public function destroy(Cutting $cutting)
    {
        abort_if($cutting->bundles()->where('status', '!=', 'cut')->exists(), 422, __('Some bundles are already in sewing.'));
        $cutting->bundles()->delete();
        $cutting->delete();

        return redirect()->route('cuttings.index')->with('ok', __('Deleted.'));
    }

    /** Scan a bundle barcode at the line: marks it as input and records sewing input. */
    public function scan(Request $r)
    {
        $d = $r->validate(['bundle_no' => 'required|max:40', 'line_id' => 'required|integer']);
        $b = Bundle::whereHas('order')->where('bundle_no', trim($d['bundle_no']))->first();
        if (! $b) {
            return back()->withErrors(['bundle_no' => __('Bundle :no not found.', ['no' => $d['bundle_no']])])->withInput();
        }
        if ($b->status !== 'cut') {
            return back()->withErrors(['bundle_no' => __('Bundle :no was already given to sewing.', ['no' => $b->bundle_no])])->withInput();
        }
        $b->update(['status' => 'input']);
        ProductionEntry::create(['order_id' => $b->order_id, 'stage' => 'sewing_input', 'date' => today()->toDateString(), 'line_id' => $d['line_id'], 'qty' => $b->qty, 'note' => $b->bundle_no]);

        return back()->withInput(['line_id' => $d['line_id']])->with('ok', __('Bundle :no (:c / :s, :q pcs) sent to sewing.', ['no' => $b->bundle_no, 'c' => $b->color, 's' => $b->size, 'q' => n($b->qty)]));
    }
}
