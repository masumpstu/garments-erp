<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Models\PurchaseOrder;
use App\Models\Requisition;
use App\Services\InventoryService as Inv;
use App\Support\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PurchaseOrderController extends Controller
{
    public function index(Request $r)
    {
        $rows = PurchaseOrder::with('supplier', 'order')->when($r->filled('status'), fn ($q) => $q->where('status', $r->status))
            ->when($r->filled('supplier_id'), fn ($q) => $q->where('supplier_id', $r->supplier_id))->latest('date')->latest('id')->paginate(30)->withQueryString();

        return view('inventory.purchase-orders.index', ['rows' => $rows]);
    }

    public function create(Request $r)
    {
        $row = new PurchaseOrder(['date' => today(), 'currency' => 'BDT', 'delivery_date' => today()->addDays(14)]);
        $lines = [['item_id' => '', 'qty' => '', 'rate' => '']];
        if ($r->filled('requisition_id') && ($req = Requisition::with('lines')->find($r->requisition_id))) {
            $row->fill(['requisition_id' => $req->id, 'order_id' => $req->order_id]);
            $lines = $req->lines->map(fn ($l) => ['item_id' => $l->item_id, 'qty' => (float) $l->qty, 'rate' => ''])->all();
        }

        return view('inventory.purchase-orders.form', ['row' => $row, 'lines' => $lines, 'items' => Item::orderBy('name')->get()]);
    }

    public function store(Request $r)
    {
        $d = $r->validate(['supplier_id' => 'required|integer', 'date' => 'required|date', 'delivery_date' => 'nullable|date', 'order_id' => 'nullable|integer',
            'requisition_id' => 'nullable|integer', 'btb_lc_id' => 'nullable|integer', 'currency' => 'required|in:BDT,USD,EUR', 'notes' => 'nullable|max:1000',
            'lines' => 'required|array|min:1', 'lines.*.item_id' => 'required|integer', 'lines.*.qty' => 'required|numeric|min:0.01', 'lines.*.rate' => 'required|numeric|min:0']);
        $po = DB::transaction(function () use ($d) {
            $po = PurchaseOrder::create(collect($d)->except('lines')->all() + ['po_no' => Inv::nextNo(PurchaseOrder::class, 'po_no', 'PUR'), 'status' => 'draft']);
            $total = 0;
            foreach ($d['lines'] as $l) {
                $amt = round($l['qty'] * $l['rate'], 2);
                $po->lines()->create(['item_id' => $l['item_id'], 'qty' => $l['qty'], 'rate' => $l['rate'], 'amount' => $amt]);
                $total += $amt;
            }
            $po->update(['total' => $total]);
            if ($po->requisition_id) {
                Requisition::where('id', $po->requisition_id)->update(['status' => 'ordered']);
            }

            return $po;
        });

        return redirect()->route('purchase-orders.show', $po)->with('ok', __('Purchase order :no saved.', ['no' => $po->po_no]));
    }

    public function show(PurchaseOrder $purchaseOrder)
    {
        return view('inventory.purchase-orders.show', ['row' => $purchaseOrder->load('lines.item', 'supplier', 'order', 'requisition', 'btbLc'),
            'grns' => \App\Models\Grn::where('purchase_order_id', $purchaseOrder->id)->latest('date')->get()]);
    }

    public function approve(PurchaseOrder $purchaseOrder)
    {
        abort_unless($purchaseOrder->status === 'draft', 422);
        $purchaseOrder->update(['status' => 'approved', 'approved_by' => auth()->id()]);

        return back()->with('ok', label('approved'));
    }

    public function cancel(PurchaseOrder $purchaseOrder)
    {
        abort_if($purchaseOrder->lines()->where('received_qty', '>', 0)->exists(), 422, __('Goods were already received against this PO.'));
        $purchaseOrder->update(['status' => 'cancelled']);

        return back()->with('ok', label('cancelled'));
    }

    public function pdf(PurchaseOrder $purchaseOrder)
    {
        return Pdf::view('pdf.purchase-order', ['po' => $purchaseOrder->load('lines.item', 'supplier', 'order')], 'purchase-order-'.$purchaseOrder->po_no);
    }
}
