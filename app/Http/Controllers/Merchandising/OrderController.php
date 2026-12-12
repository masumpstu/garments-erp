<?php

namespace App\Http\Controllers\Merchandising;

use App\Http\Controllers\Controller;
use App\Models\BomItem;
use App\Models\Costing;
use App\Models\Order;
use App\Models\Style;
use App\Models\TnaTask;
use App\Services\MerchandisingService as MS;
use App\Support\Excel;
use App\Support\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public const STATUSES = ['inquiry', 'confirmed', 'in_production', 'shipped', 'closed', 'cancelled'];

    public function index(Request $r)
    {
        $q = Order::query()
            ->when($r->filled('buyer_id'), fn ($q) => $q->where('buyer_id', $r->buyer_id))
            ->when($r->filled('status'), fn ($q) => $q->where('status', $r->status), fn ($q) => $r->has('status') ? $q : $q->whereNotIn('status', ['closed', 'cancelled']))
            ->when($r->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('po_no', 'like', '%'.$r->q.'%')->orWhereHas('style', fn ($s) => $s->where('style_no', 'like', '%'.$r->q.'%'))))
            ->orderBy('shipment_date');
        // totals come from the plain filtered query: MySQL refuses aggregates next to the withCount sub-select
        $sum = (clone $q)->reorder()->selectRaw('count(*) c, sum(quantity) q, sum(quantity * fob) v')->first();
        $q->with('style', 'buyer')->withCount(['tnaTasks as delayed_count' => fn ($t) => $t->whereNull('actual_date')->where('planned_date', '<', today()->toDateString())]);
        if ($r->input('export') === 'xlsx') {
            return Excel::download('orders.xlsx', ['PO', 'Style', 'Buyer', 'Order date', 'Qty', 'FOB', 'Currency', 'Value', 'Shipment date', 'Status'],
                $q->get()->map(fn ($o) => [$o->po_no, $o->style?->style_no, $o->buyer?->name, $o->order_date->toDateString(), $o->quantity, $o->fob, $o->currency, round($o->quantity * $o->fob, 2), $o->shipment_date->toDateString(), $o->status])->all());
        }

        return view('merchandising.orders.index', ['orders' => $q->paginate(30)->withQueryString(), 'sum' => $sum]);
    }

    public function create()
    {
        return view('merchandising.orders.form', ['order' => new Order(['order_date' => today(), 'shipment_date' => today()->addDays(90), 'currency' => 'USD', 'status' => 'confirmed']), 'matrix' => []]);
    }

    public function store(Request $r)
    {
        [$d, $rows] = $this->validated($r);
        $order = DB::transaction(function () use ($d, $rows) {
            $o = Order::create($d);
            $o->breakdowns()->createMany($rows);
            MS::generateTna($o);

            return $o;
        });

        return redirect()->route('orders.show', $order)->with('ok', __('Order saved.').($order->tnaTasks()->exists() ? ' '.__('TNA plan created from the template.') : ''));
    }

    public function edit(Order $order)
    {
        return view('merchandising.orders.form', ['order' => $order, 'matrix' => $order->breakdowns->map(fn ($b) => ['color' => $b->color, 'size' => $b->size, 'qty' => $b->quantity])->all()]);
    }

    public function update(Request $r, Order $order)
    {
        [$d, $rows] = $this->validated($r, $order);
        $shipChanged = $order->shipment_date->toDateString() !== $d['shipment_date'] || $order->order_date->toDateString() !== $d['order_date'];
        DB::transaction(function () use ($order, $d, $rows, $shipChanged) {
            $order->update($d);
            $order->breakdowns()->delete();
            $order->breakdowns()->createMany($rows);
            if ($shipChanged || ! $order->tnaTasks()->exists()) {
                MS::generateTna($order->fresh());
            }
            if ($order->costing && $order->bomItems()->exists()) {
                MS::generateBom($order->fresh());
            }
        });

        return redirect()->route('orders.show', $order)->with('ok', __('Saved.'));
    }

    protected function validated(Request $r, ?Order $o = null): array
    {
        $d = $r->validate([
            'style_id' => 'required|integer', 'po_no' => 'required|max:60', 'order_date' => 'required|date', 'shipment_date' => 'required|date|after_or_equal:order_date',
            'fob' => 'required|numeric|min:0', 'currency' => 'required|in:USD,EUR,GBP,BDT', 'status' => 'required|in:'.implode(',', self::STATUSES),
            'tna_template_id' => 'nullable|integer', 'remarks' => 'nullable|max:2000', 'breakdown' => 'nullable|string',
        ]);
        $style = Style::findOrFail($d['style_id']);
        $rows = MS::parseBreakdown($d['breakdown'] ?? null);
        if (! $rows) {
            throw \Illuminate\Validation\ValidationException::withMessages(['breakdown' => __('Enter at least one color and size quantity.')]);
        }
        unset($d['breakdown']);
        $d['buyer_id'] = $style->buyer_id;
        $d['quantity'] = array_sum(array_column($rows, 'quantity'));

        return [$d, $rows];
    }

    public function show(Order $order)
    {
        $order->load('style.buyer', 'style.season', 'breakdowns', 'costing', 'bomItems.item', 'tnaTasks', 'tnaTemplate');
        $costing = $order->costing;

        return view('merchandising.orders.show', [
            'order' => $order, 'totals' => $costing ? MS::totals($costing, $order) : null,
            'samples' => \App\Models\Sample::where(fn ($q) => $q->where('order_id', $order->id)->orWhere(fn ($w) => $w->whereNull('order_id')->where('style_id', $order->style_id)))->latest('id')->get(),
            'tna' => $order->tnaTasks->sortBy(['planned_date', 'sort'])->values(),
        ]);
    }

    public function destroy(Order $order)
    {
        DB::transaction(function () use ($order) {
            $order->breakdowns()->delete();
            $order->bomItems()->delete();
            $order->tnaTasks()->delete();
            $order->costing()?->delete();
            $order->delete();
        });

        return redirect()->route('orders.index')->with('ok', __('Deleted.'));
    }

    // ---------------- Costing ----------------
    public function costing(Order $order)
    {
        $c = $order->costing ?? new Costing(['commercial_pct' => setting('costing_commercial_pct', 2), 'commission_pct' => 0,
            'fabrics' => [['description' => 'Body fabric', 'uom' => 'kg', 'consumption' => 0, 'wastage' => 5, 'rate' => 0]],
            'trims' => [['description' => 'Sewing thread', 'uom' => 'cone', 'consumption' => 0, 'wastage' => 3, 'rate' => 0]]]);

        return view('merchandising.orders.costing', ['order' => $order->load('style'), 'c' => $c, 'items' => \App\Models\Item::orderBy('name')->get(['id', 'name', 'uom', 'category'])]);
    }

    public function saveCosting(Request $r, Order $order)
    {
        abort_if($order->costing?->status === 'approved' && ! $r->boolean('reopen'), 422, __('Approved costing is locked.'));
        $d = $r->validate([
            'fabrics' => 'nullable|array', 'trims' => 'nullable|array',
            'fabrics.*.description' => 'nullable|max:190', 'trims.*.description' => 'nullable|max:190',
            'cm_per_dozen' => 'required|numeric|min:0', 'wash_per_dozen' => 'nullable|numeric|min:0', 'print_per_dozen' => 'nullable|numeric|min:0',
            'embroidery_per_dozen' => 'nullable|numeric|min:0', 'others_per_dozen' => 'nullable|numeric|min:0',
            'commercial_pct' => 'nullable|numeric|min:0|max:50', 'commission_pct' => 'nullable|numeric|min:0|max:50',
        ]);
        $clean = fn ($lines) => array_values(array_filter(array_map(fn ($l) => [
            'item_id' => $l['item_id'] ?? null, 'description' => trim((string) ($l['description'] ?? '')), 'uom' => $l['uom'] ?? 'pcs',
            'consumption' => (float) ($l['consumption'] ?? 0), 'wastage' => (float) ($l['wastage'] ?? 0), 'rate' => (float) ($l['rate'] ?? 0),
        ], $lines ?? []), fn ($l) => $l['description'] !== ''));
        $c = $order->costing ?? new Costing(['order_id' => $order->id]);
        $c->fill([
            'fabrics' => $clean((array) $r->input('fabrics', [])), 'trims' => $clean((array) $r->input('trims', [])),
            'cm_per_dozen' => $d['cm_per_dozen'], 'wash_per_dozen' => $d['wash_per_dozen'] ?? 0, 'print_per_dozen' => $d['print_per_dozen'] ?? 0,
            'embroidery_per_dozen' => $d['embroidery_per_dozen'] ?? 0, 'others_per_dozen' => $d['others_per_dozen'] ?? 0,
            'commercial_pct' => $d['commercial_pct'] ?? 0, 'commission_pct' => $d['commission_pct'] ?? 0, 'status' => 'draft',
        ]);
        $t = MS::totals($c, $order);
        $c->fill(['total_cost_per_dozen' => $t['total_cost_per_dozen'], 'fob_per_dozen' => $t['fob_per_dozen'], 'profit_per_dozen' => $t['profit_per_dozen'], 'profit_pct' => $t['profit_pct']]);
        $c->save();
        if ($r->boolean('make_bom')) {
            MS::generateBom($order->fresh());
        }

        return redirect()->route('orders.show', [$order, 'tab' => 'costing'])->with('ok', __('Costing saved. Margin :p%.', ['p' => n($t['profit_pct'], 2)]));
    }

    public function approveCosting(Order $order)
    {
        $c = $order->costing;
        abort_unless($c, 404);
        $c->update(['status' => 'approved', 'approved_by' => auth()->id()]);
        if (! $order->bomItems()->exists()) {
            MS::generateBom($order);
        }

        return back()->with('ok', __('Costing approved. BOM is ready.'));
    }

    public function costingPdf(Order $order)
    {
        $order->load('style.buyer', 'costing', 'breakdowns');
        abort_unless($order->costing, 404);

        return Pdf::view('pdf.costing', ['order' => $order, 'c' => $order->costing, 't' => MS::totals($order->costing, $order)], 'costing-'.$order->po_no);
    }

    // ---------------- BOM ----------------
    public function generateBom(Order $order)
    {
        $n = MS::generateBom($order->load('costing'));

        return redirect()->route('orders.show', [$order, 'tab' => 'bom'])->with($n ? 'ok' : 'err', $n ? __(':n BOM lines created from the costing.', ['n' => n($n)]) : __('Save the costing first.'));
    }

    public function updateBom(Request $r, BomItem $bom)
    {
        abort_unless($bom->order, 404);
        $bom->update($r->validate(['item_id' => 'nullable|integer', 'required_qty' => 'required|numeric|min:0', 'rate' => 'nullable|numeric|min:0']));

        return back()->with('ok', __('Saved.'));
    }

    // ---------------- TNA ----------------
    public function regenerateTna(Request $r, Order $order)
    {
        if ($r->filled('tna_template_id')) {
            $order->update(['tna_template_id' => $r->integer('tna_template_id')]);
        }
        $n = MS::generateTna($order->fresh());

        return redirect()->route('orders.show', [$order, 'tab' => 'tna'])->with('ok', __(':n TNA tasks planned.', ['n' => n($n)]));
    }

    public function updateTask(Request $r, TnaTask $task)
    {
        abort_unless($task->order, 404);
        $d = $r->validate(['planned_date' => 'nullable|date', 'actual_date' => 'nullable|date', 'remarks' => 'nullable|max:255', 'responsible' => 'nullable|max:100']);
        $d = array_filter($d, fn ($v, $k) => $r->has($k), ARRAY_FILTER_USE_BOTH);
        if (array_key_exists('actual_date', $d)) {
            $d['status'] = $d['actual_date'] ? 'done' : 'pending';
        }
        $task->update($d);

        return back()->with('ok', __('Saved.'));
    }
}
