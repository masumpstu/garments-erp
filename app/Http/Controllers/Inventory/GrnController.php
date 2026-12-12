<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Models\Grn;
use App\Models\Item;
use App\Models\PurchaseOrder;
use App\Services\InventoryService as Inv;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GrnController extends Controller
{
    public function index(Request $r)
    {
        $rows = Grn::with('supplier', 'purchaseOrder', 'order')->withCount('lines')->when($r->filled('store'), fn ($q) => $q->where('store', $r->store))->latest('date')->latest('id')->paginate(30)->withQueryString();

        return view('inventory.grns.index', ['rows' => $rows]);
    }

    public function create(Request $r)
    {
        $row = new Grn(['date' => today(), 'store' => 'fabric']);
        $lines = [['item_id' => '', 'po_line_id' => '', 'qty' => '', 'rate' => '', 'rolls' => '']];
        if ($r->filled('purchase_order_id') && ($po = PurchaseOrder::with('lines.item')->find($r->purchase_order_id))) {
            $row->fill(['purchase_order_id' => $po->id, 'supplier_id' => $po->supplier_id, 'order_id' => $po->order_id, 'store' => $po->lines->first()?->item?->category ?? 'general']);
            $lines = $po->lines->filter(fn ($l) => $l->received_qty < $l->qty)->map(fn ($l) => ['item_id' => $l->item_id, 'po_line_id' => $l->id, 'qty' => round($l->qty - $l->received_qty, 2), 'rate' => (float) $l->rate, 'rolls' => ''])->values()->all();
        }

        return view('inventory.grns.form', ['row' => $row, 'lines' => $lines, 'items' => Item::orderBy('name')->get(),
            'pos' => PurchaseOrder::with('supplier')->whereIn('status', ['approved', 'partial'])->latest('id')->get()]);
    }

    public function store(Request $r)
    {
        $d = $r->validate(['date' => 'required|date|before_or_equal:today', 'purchase_order_id' => 'nullable|integer', 'supplier_id' => 'nullable|integer', 'order_id' => 'nullable|integer',
            'store' => 'required|in:'.implode(',', array_keys(Inv::STORES)), 'challan_no' => 'nullable|max:60', 'notes' => 'nullable|max:1000',
            'lines' => 'required|array|min:1', 'lines.*.item_id' => 'required|integer', 'lines.*.po_line_id' => 'nullable|integer', 'lines.*.qty' => 'required|numeric|min:0.01',
            'lines.*.rate' => 'nullable|numeric|min:0', 'lines.*.rolls' => 'nullable|integer|min:0']);
        if (! empty($d['purchase_order_id'])) {
            $po = PurchaseOrder::findOrFail($d['purchase_order_id']);
            abort_unless(in_array($po->status, ['approved', 'partial']), 422, __('The purchase order must be approved first.'));
        }
        $grn = DB::transaction(function () use ($d) {
            $grn = Grn::create(collect($d)->except('lines')->all() + ['grn_no' => Inv::nextNo(Grn::class, 'grn_no', 'GRN')]);
            $grn->lines()->createMany(array_map(fn ($l) => ['item_id' => $l['item_id'], 'po_line_id' => ($l['po_line_id'] ?? null) ?: null, 'qty' => $l['qty'], 'rate' => $l['rate'] ?? 0, 'rolls' => ($l['rolls'] ?? null) ?: null], $d['lines']));
            Inv::postGrn($grn->load('lines'));

            return $grn;
        });

        return redirect()->route('grns.show', $grn)->with('ok', __('Goods received. :no posted to stock.', ['no' => $grn->grn_no]));
    }

    public function show(Grn $grn)
    {
        return view('inventory.grns.show', ['row' => $grn->load('lines.item', 'supplier', 'purchaseOrder', 'order')]);
    }
}
