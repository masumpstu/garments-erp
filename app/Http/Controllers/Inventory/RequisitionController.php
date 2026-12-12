<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Models\Requisition;
use App\Services\InventoryService as Inv;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RequisitionController extends Controller
{
    public function index(Request $r)
    {
        $rows = Requisition::with('order')->withCount('lines')->when($r->filled('status'), fn ($q) => $q->where('status', $r->status))->latest('date')->latest('id')->paginate(30)->withQueryString();

        return view('inventory.requisitions.index', ['rows' => $rows]);
    }

    public function create(Request $r)
    {
        $lines = [];
        if ($r->filled('order_id')) { // pre-fill from the order's BOM
            $order = \App\Models\Order::with('bomItems')->find($r->order_id);
            foreach ($order?->bomItems ?? [] as $b) {
                if ($b->item_id) {
                    $lines[] = ['item_id' => $b->item_id, 'qty' => (float) $b->required_qty, 'remarks' => 'BOM'];
                }
            }
        }

        return view('inventory.requisitions.form', ['row' => new Requisition(['date' => today(), 'order_id' => $r->order_id]), 'lines' => $lines ?: [['item_id' => '', 'qty' => '', 'remarks' => '']], 'items' => Item::orderBy('name')->get()]);
    }

    public function store(Request $r)
    {
        $d = $r->validate(['date' => 'required|date', 'order_id' => 'nullable|integer', 'department' => 'nullable|max:60', 'notes' => 'nullable|max:1000',
            'lines' => 'required|array|min:1', 'lines.*.item_id' => 'required|integer', 'lines.*.qty' => 'required|numeric|min:0.01', 'lines.*.remarks' => 'nullable|max:190']);
        $req = DB::transaction(function () use ($d) {
            $req = Requisition::create(collect($d)->except('lines')->all() + ['req_no' => Inv::nextNo(Requisition::class, 'req_no', 'REQ'), 'status' => 'pending', 'requested_by' => auth()->id()]);
            $req->lines()->createMany($d['lines']);

            return $req;
        });

        return redirect()->route('requisitions.show', $req)->with('ok', __('Requisition :no saved.', ['no' => $req->req_no]));
    }

    public function show(Requisition $requisition)
    {
        return view('inventory.requisitions.show', ['row' => $requisition->load('lines.item', 'order')]);
    }

    public function decide(Request $r, Requisition $requisition)
    {
        abort_unless($requisition->status === 'pending', 422);
        $requisition->update(['status' => $r->input('status') === 'approved' ? 'approved' : 'rejected', 'approved_by' => auth()->id()]);

        return back()->with('ok', label($requisition->status));
    }

    public function destroy(Requisition $requisition)
    {
        abort_unless($requisition->status === 'pending', 422);
        $requisition->lines()->delete();
        $requisition->delete();

        return redirect()->route('requisitions.index')->with('ok', __('Deleted.'));
    }
}
