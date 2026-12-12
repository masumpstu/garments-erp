<?php

namespace Tests\Feature;

use App\Models\Buyer;
use App\Models\Order;
use App\Models\Style;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MerchandisingTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_matrix_costing_bom_and_tna(): void
    {
        $this->setUpCompany();
        $this->actingAs($this->admin);
        $buyer = Buyer::create(['name' => 'Test Buyer']);
        $style = Style::create(['buyer_id' => $buyer->id, 'style_no' => 'ST-1', 'description' => 'Tee', 'smv' => 10]);

        $this->post('/orders', [
            'style_id' => $style->id, 'po_no' => 'PO-1', 'order_date' => '2027-01-01', 'shipment_date' => '2027-04-01', 'fob' => 3.5,
            'currency' => 'USD', 'status' => 'confirmed', 'tna_template_id' => \App\Models\TnaTemplate::value('id'),
            'breakdown' => json_encode([['color' => 'Navy', 'size' => 'M', 'qty' => 600], ['color' => 'Navy', 'size' => 'L', 'qty' => 600], ['color' => 'Red', 'size' => 'M', 'qty' => 0]]),
        ])->assertRedirect();
        $o = Order::firstOrFail();
        $this->assertSame(1200, (int) $o->quantity);
        $this->assertSame(2, $o->breakdowns()->count());
        $this->assertSame($buyer->id, $o->buyer_id);
        $this->assertGreaterThan(10, $o->tnaTasks()->count());
        $this->assertSame('2027-03-31', $o->tnaTasks()->where('task', 'Ex-factory')->value('planned_date')->toDateString()); // 1 day before shipment

        $this->post("/orders/{$o->id}/costing", [
            'fabrics' => [['description' => 'Jersey', 'uom' => 'kg', 'consumption' => 3, 'wastage' => 10, 'rate' => 5]],
            'trims' => [['description' => 'Label', 'uom' => 'pcs', 'consumption' => 12, 'wastage' => 0, 'rate' => 0.05]],
            'cm_per_dozen' => 8, 'commercial_pct' => 2, 'make_bom' => 1,
        ])->assertRedirect();
        $c = $o->fresh()->costing;
        // fabric 3×1.1×5 = 16.5, trims 0.6, CM 8, commercial 2% of 42 = 0.84 → 25.94; FOB/dz 42
        $this->assertEqualsWithDelta(25.94, (float) $c->total_cost_per_dozen, 0.001);
        $this->assertEqualsWithDelta(16.06, (float) $c->profit_per_dozen, 0.001);
        $bom = $o->bomItems()->where('description', 'Jersey')->firstOrFail();
        $this->assertEqualsWithDelta(100 * 3 * 1.1, (float) $bom->required_qty, 0.01); // 1,200 pcs = 100 dozen

        $this->get("/orders/{$o->id}")->assertOk()->assertSee('PO-1');
        $this->get('/tna')->assertOk();
        $this->get("/orders/{$o->id}/costing/pdf")->assertOk();
    }
}
