<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Models\StockMove;
use App\Services\InventoryService as Inv;
use App\Support\Excel;
use Illuminate\Http\Request;

class StockController extends Controller
{
    /** Balance by item and store, optionally for one order. */
    public function index(Request $r)
    {
        $q = StockMove::selectRaw('item_id, store, sum(qty) as bal, sum(case when qty > 0 then qty * rate else 0 end) as in_value, sum(case when qty > 0 then qty else 0 end) as in_qty')
            ->groupBy('item_id', 'store');
        if ($r->filled('store')) {
            $q->where('store', $r->store);
        }
        if ($r->filled('order_id')) {
            $q->where('order_id', $r->order_id);
        }
        $rows = $q->get();
        $items = Item::whereIn('id', $rows->pluck('item_id'))->get()->keyBy('id');
        $data = $rows->map(fn ($x) => (object) ['item' => $items[$x->item_id] ?? null, 'store' => $x->store, 'bal' => round((float) $x->bal, 2),
            'avg' => $x->in_qty > 0 ? round($x->in_value / $x->in_qty, 4) : 0])->filter(fn ($x) => $x->item)->sortBy(fn ($x) => $x->store.$x->item->name)->values();
        if ($r->input('export') === 'xlsx') {
            return Excel::download('stock.xlsx', ['Store', 'Item', 'Code', 'Unit', 'Balance', 'Avg rate', 'Value', 'Re-order level'],
                $data->map(fn ($x) => [$x->store, $x->item->name, $x->item->code, $x->item->uom, $x->bal, $x->avg, round($x->bal * $x->avg, 2), $x->item->reorder_level])->all());
        }
        $byOrder = StockMove::selectRaw('order_id, sum(qty) as bal, count(distinct item_id) as items')->whereNotNull('order_id')->groupBy('order_id')->get();

        return view('inventory.stock', ['data' => $data, 'low' => Inv::lowStock(), 'byOrder' => $byOrder,
            'orders' => \App\Models\Order::with('style')->whereIn('id', $byOrder->pluck('order_id'))->get()->keyBy('id')]);
    }

    /** Running ledger of one item. */
    public function ledger(Request $r, Item $item)
    {
        $moves = StockMove::where('item_id', $item->id)->when($r->filled('store'), fn ($q) => $q->where('store', $r->store))
            ->with('order')->orderBy('date')->orderBy('id')->get();
        $bal = 0;
        foreach ($moves as $m) {
            $bal += (float) $m->qty;
            $m->running = round($bal, 2);
        }

        return view('inventory.ledger', ['item' => $item, 'moves' => $moves->reverse()->values()]);
    }
}
