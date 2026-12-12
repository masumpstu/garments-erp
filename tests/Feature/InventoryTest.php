<?php

namespace Tests\Feature;

use App\Models\Grn;
use App\Models\Item;
use App\Models\PurchaseOrder;
use App\Models\StockIssue;
use App\Models\Supplier;
use App\Services\InventoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpCompany();
        $this->actingAs($this->admin);
    }

    public function test_po_grn_issue_flow_updates_stock_and_po_status(): void
    {
        $item = Item::create(['category' => 'fabric', 'name' => 'Test jersey', 'code' => 'T-1', 'uom' => 'kg', 'reorder_level' => 50]);
        $sup = Supplier::create(['name' => 'Test supplier', 'type' => 'fabric']);

        $this->post(route('purchase-orders.store'), ['supplier_id' => $sup->id, 'date' => today()->toDateString(), 'currency' => 'BDT',
            'lines' => [['item_id' => $item->id, 'qty' => 100, 'rate' => 500]]])->assertRedirect();
        $po = PurchaseOrder::latest('id')->first();
        $this->assertSame('draft', $po->status);
        $this->assertEquals(50000, (float) $po->total);
        $this->assertMatchesRegularExpression('/^PUR-\d{4}-0001$/', $po->po_no);

        // a draft PO cannot be received
        $this->post(route('grns.store'), ['date' => today()->toDateString(), 'store' => 'fabric', 'purchase_order_id' => $po->id,
            'lines' => [['item_id' => $item->id, 'qty' => 10, 'po_line_id' => $po->lines[0]->id]]])->assertStatus(422);

        $this->post(route('purchase-orders.approve', $po))->assertRedirect();
        $this->post(route('grns.store'), ['date' => today()->toDateString(), 'store' => 'fabric', 'purchase_order_id' => $po->id, 'supplier_id' => $sup->id,
            'lines' => [['item_id' => $item->id, 'qty' => 60, 'rate' => 500, 'po_line_id' => $po->lines[0]->id]]])->assertRedirect();
        $this->assertSame('partial', $po->fresh()->status);
        $this->assertEquals(60, InventoryService::balance($item->id, 'fabric'));

        $this->post(route('grns.store'), ['date' => today()->toDateString(), 'store' => 'fabric', 'purchase_order_id' => $po->id,
            'lines' => [['item_id' => $item->id, 'qty' => 40, 'rate' => 500, 'po_line_id' => $po->lines[0]->id]]])->assertRedirect();
        $this->assertSame('received', $po->fresh()->status);
        $this->assertEquals(100, (float) $po->lines()->first()->received_qty);
        $this->assertEquals(20000, (float) Grn::latest('id')->first()->total);

        // issue more than in stock is refused, and nothing is written
        $this->from(route('stock-issues.create'))->post(route('stock-issues.store'), ['date' => today()->toDateString(), 'type' => 'issue', 'store' => 'fabric', 'department' => 'cutting',
            'lines' => [['item_id' => $item->id, 'qty' => 150]]])->assertSessionHasErrors('lines');
        $this->assertSame(0, StockIssue::count());
        $this->assertEquals(100, InventoryService::balance($item->id, 'fabric'));

        $this->post(route('stock-issues.store'), ['date' => today()->toDateString(), 'type' => 'issue', 'store' => 'fabric', 'department' => 'cutting',
            'lines' => [['item_id' => $item->id, 'qty' => 70]]])->assertRedirect(route('stock-issues.index'));
        $this->post(route('stock-issues.store'), ['date' => today()->toDateString(), 'type' => 'return', 'store' => 'fabric', 'department' => 'cutting',
            'lines' => [['item_id' => $item->id, 'qty' => 5]]])->assertRedirect();
        $this->post(route('stock-issues.store'), ['date' => today()->toDateString(), 'type' => 'transfer', 'store' => 'fabric', 'to_store' => 'general',
            'lines' => [['item_id' => $item->id, 'qty' => 10]]])->assertRedirect();
        $this->assertEquals(25, InventoryService::balance($item->id, 'fabric'));
        $this->assertEquals(10, InventoryService::balance($item->id, 'general'));

        // 35 in total, below the re-order level of 50
        $this->assertTrue(InventoryService::lowStock()->contains('id', $item->id));
        $this->get(route('stock.index'))->assertOk()->assertSee('Test jersey');
        $this->get(route('stock.ledger', $item))->assertOk();
    }

    public function test_requisition_approval_and_po_from_it(): void
    {
        $item = Item::create(['category' => 'general', 'name' => 'Oil', 'uom' => 'ltr']);
        $this->post(route('requisitions.store'), ['date' => today()->toDateString(), 'department' => 'maintenance',
            'lines' => [['item_id' => $item->id, 'qty' => 12]]])->assertRedirect();
        $req = \App\Models\Requisition::latest('id')->first();
        $this->post(route('requisitions.decide', $req), ['status' => 'approved'])->assertRedirect();
        $this->assertSame('approved', $req->fresh()->status);
        $this->get(route('purchase-orders.create', ['requisition_id' => $req->id]))->assertOk()->assertSee($req->req_no);
    }

    public function test_pages_open(): void
    {
        foreach (['requisitions.index', 'requisitions.create', 'purchase-orders.index', 'purchase-orders.create', 'grns.index', 'grns.create', 'stock-issues.index', 'stock-issues.create', 'stock.index'] as $r) {
            $this->get(route($r))->assertOk();
        }
    }
}
