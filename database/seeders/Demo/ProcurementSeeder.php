<?php

namespace Database\Seeders\Demo;

use App\Models\Grn;
use App\Models\Item;
use App\Models\Order;
use App\Models\PurchaseOrder;
use App\Models\Requisition;
use App\Models\StockIssue;
use App\Models\Supplier;
use App\Services\InventoryService;

/** Requisition → PO → GRN → issue for each demo order, plus a few general-store items (one below re-order level). */
class ProcurementSeeder
{
    protected int $cid;

    protected int $seq = 0;

    protected function no(string $prefix, $date): string
    {
        return $prefix.'-'.$date->format('ym').'-'.str_pad((string) ++$this->seq, 4, '0', STR_PAD_LEFT);
    }

    public function runFor(int $cid): void
    {
        $this->cid = $cid;
        $sup = Supplier::withoutGlobalScopes()->where('company_id', $cid)->get()->keyBy('type');
        $orders = Order::withoutGlobalScopes()->where('company_id', $cid)->with('bomItems')->orderBy('shipment_date')->get(); // nearest shipment is furthest along
        foreach ($orders as $k => $order) {
            $d = today()->subDays(40 - $k * 8);
            $lines = $order->bomItems->filter(fn ($b) => $b->item_id)->values();
            if ($lines->isEmpty()) {
                continue;
            }
            $req = Requisition::withoutGlobalScopes()->create(['company_id' => $cid, 'req_no' => $this->no('REQ', $d), 'date' => $d->toDateString(), 'order_id' => $order->id,
                'department' => 'cutting', 'status' => 'ordered', 'notes' => 'Materials for '.$order->po_no]);
            $req->lines()->createMany($lines->map(fn ($b) => ['item_id' => $b->item_id, 'qty' => $b->required_qty, 'remarks' => 'BOM'])->all());

            foreach ($lines->groupBy('category') as $cat => $group) {
                $supplier = $sup[$cat] ?? $sup->first();
                $po = PurchaseOrder::withoutGlobalScopes()->create(['company_id' => $cid, 'po_no' => $this->no('PUR', $d), 'supplier_id' => $supplier->id, 'date' => $d->copy()->addDay()->toDateString(),
                    'order_id' => $order->id, 'requisition_id' => $req->id, 'delivery_date' => $d->copy()->addDays(12)->toDateString(), 'currency' => 'BDT', 'status' => 'approved', 'approved_by' => 1]);
                $total = 0;
                foreach ($group as $b) {
                    $rate = round((float) $b->rate * 118, 2); // costing is in USD; buy in Taka
                    $po->lines()->create(['item_id' => $b->item_id, 'qty' => $b->required_qty, 'rate' => $rate, 'amount' => round($b->required_qty * $rate, 2)]);
                    $total += $b->required_qty * $rate;
                }
                $po->update(['total' => round($total, 2)]);
                if ($k === 2) {
                    continue; // newest order: PO approved, goods not yet in
                }
                // first order fully received, second one partly
                $gd = $d->copy()->addDays(10);
                $grn = Grn::withoutGlobalScopes()->create(['company_id' => $cid, 'grn_no' => $this->no('GRN', $gd), 'purchase_order_id' => $po->id, 'supplier_id' => $supplier->id,
                    'order_id' => $order->id, 'date' => $gd->toDateString(), 'store' => $cat === 'fabric' ? 'fabric' : 'trims', 'challan_no' => 'CH-'.(3100 + $this->seq)]);
                foreach ($po->lines as $l) {
                    $grn->lines()->create(['item_id' => $l->item_id, 'po_line_id' => $l->id, 'qty' => $k === 0 ? $l->qty : round($l->qty * 0.6, 2), 'rate' => $l->rate,
                        'rolls' => $cat === 'fabric' ? (int) ceil($l->qty / 25) : null]);
                }
                InventoryService::postGrn($grn->load('lines'));
            }

            if ($k < 2) { // issue fabric to cutting, trims to sewing
                foreach (['fabric' => 'cutting', 'trims' => 'sewing'] as $store => $dept) {
                    $id = $d->copy()->addDays(13);
                    $have = \App\Models\StockMove::withoutGlobalScopes()->where('company_id', $cid)->where('store', $store)->where('order_id', $order->id)->selectRaw('item_id, sum(qty) q')->groupBy('item_id')->pluck('q', 'item_id');
                    if ($have->isEmpty()) {
                        continue;
                    }
                    $doc = StockIssue::withoutGlobalScopes()->create(['company_id' => $cid, 'issue_no' => $this->no('ISS', $id), 'date' => $id->toDateString(), 'type' => 'issue',
                        'store' => $store, 'order_id' => $order->id, 'department' => $dept]);
                    $doc->lines()->createMany($have->map(fn ($q, $item) => ['item_id' => $item, 'qty' => round($q * ($k === 0 ? 0.85 : 0.5), 2)])->values()->all());
                    InventoryService::postIssue($doc->load('lines'));
                }
            }
        }

        // general store: oil below re-order level, needles well stocked, then a small return
        $items = Item::withoutGlobalScopes()->where('company_id', $cid)->get()->keyBy('code');
        $gd = today()->subDays(20);
        $grn = Grn::withoutGlobalScopes()->create(['company_id' => $cid, 'grn_no' => $this->no('GRN', $gd), 'supplier_id' => $sup['general']?->id, 'date' => $gd->toDateString(), 'store' => 'general', 'challan_no' => 'GMP-118', 'notes' => 'Cash purchase']);
        $grn->lines()->createMany([['item_id' => $items['GN-OIL']->id, 'qty' => 40, 'rate' => 420], ['item_id' => $items['GN-NDL']->id, 'qty' => 2000, 'rate' => 9]]);
        InventoryService::postGrn($grn->load('lines'));
        $iss = StockIssue::withoutGlobalScopes()->create(['company_id' => $cid, 'issue_no' => $this->no('ISS', $gd), 'date' => today()->subDays(5)->toDateString(), 'type' => 'issue', 'store' => 'general', 'department' => 'maintenance']);
        $iss->lines()->createMany([['item_id' => $items['GN-OIL']->id, 'qty' => 28], ['item_id' => $items['GN-NDL']->id, 'qty' => 600]]);
        InventoryService::postIssue($iss->load('lines'));
        $ret = StockIssue::withoutGlobalScopes()->create(['company_id' => $cid, 'issue_no' => $this->no('RTN', $gd), 'date' => today()->subDays(2)->toDateString(), 'type' => 'return', 'store' => 'general', 'department' => 'maintenance', 'notes' => 'Unused needles']);
        $ret->lines()->create(['item_id' => $items['GN-NDL']->id, 'qty' => 50]);
        InventoryService::postIssue($ret->load('lines'));

        // one requisition waiting for approval
        $req = Requisition::withoutGlobalScopes()->create(['company_id' => $cid, 'req_no' => $this->no('REQ', today()), 'date' => today()->toDateString(), 'department' => 'maintenance', 'status' => 'pending', 'notes' => 'Monthly maintenance']);
        $req->lines()->createMany([['item_id' => $items['GN-OIL']->id, 'qty' => 40, 'remarks' => 'Below re-order level'], ['item_id' => $items['GN-NDL']->id, 'qty' => 1000]]);
    }
}
