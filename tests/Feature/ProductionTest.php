<?php

namespace Tests\Feature;

use App\Models\Bundle;
use App\Models\Buyer;
use App\Models\Cutting;
use App\Models\FinalInspection;
use App\Models\HourlyOutput;
use App\Models\Line;
use App\Models\LinePlan;
use App\Models\Order;
use App\Models\ProductionEntry;
use App\Models\QcInspection;
use App\Models\Style;
use App\Services\ProductionService as P;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductionTest extends TestCase
{
    use RefreshDatabase;

    protected Order $order;

    protected Line $line;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpCompany();
        $this->actingAs($this->admin);
        $buyer = Buyer::create(['name' => 'B']);
        $style = Style::create(['buyer_id' => $buyer->id, 'style_no' => 'S1', 'smv' => 12]);
        $this->order = Order::create(['style_id' => $style->id, 'buyer_id' => $buyer->id, 'po_no' => 'PO-9', 'order_date' => today()->subMonth()->toDateString(),
            'shipment_date' => today()->addMonth()->toDateString(), 'quantity' => 1000, 'fob' => 3, 'currency' => 'USD', 'status' => 'confirmed']);
        foreach (['S', 'M', 'L'] as $s) {
            $this->order->breakdowns()->create(['color' => 'Navy', 'size' => $s, 'quantity' => 300]);
        }
        $f = \App\Models\Factory::create(['name' => 'F1']);
        $this->line = Line::create(['factory_id' => $f->id, 'name' => 'Line-01', 'capacity_operators' => 30]);
    }

    public function test_formulas(): void
    {
        // 30 operators, SMV 12, 65 % → 30 × 60 ÷ 12 × 0.65 = 97.5 → 97
        $this->assertSame(97, P::suggestedTarget(30, 12, 65));
        // 900 pcs × 12 min ÷ (36 people × 10 h × 60) = 50 %
        $this->assertEquals(50.0, P::efficiency(900, 12, 36, 10));
        $this->assertEquals(4.0, P::dhu(20, 500));
        $plan = P::aqlPlan(3000, '2.5');
        $this->assertSame([125, 7, 8], [$plan['sample'], $plan['accept'], $plan['reject']]);
        $this->assertSame(10, $plan['minor_accept']);
        $this->assertSame('pass', P::aqlResult(3000, '2.5', 0, 7, 10)['result']);
        $this->assertSame('fail', P::aqlResult(3000, '2.5', 0, 8, 0)['result']);
        $this->assertSame('fail', P::aqlResult(3000, '2.5', 1, 0, 0)['result']);
        $this->assertSame(32, P::aqlPlan(200)['sample']);
    }

    public function test_cutting_makes_bundles_and_scan_records_input(): void
    {
        $this->post(route('cuttings.store'), ['order_id' => $this->order->id, 'date' => today()->toDateString(), 'color' => 'Navy', 'lay_no' => 1,
            'plies' => 50, 'bundle_size' => 20, 'ratio' => ['S' => 1, 'M' => 2, 'L' => 1]])->assertRedirect();
        $c = Cutting::firstOrFail();
        $this->assertSame(200, (int) $c->total_qty);        // 50 plies × 4 pcs
        $this->assertSame(11, $c->bundles()->count());      // S 50 → 3, M 100 → 5, L 50 → 3
        $this->assertSame(100, (int) $c->bundles()->where('size', 'M')->sum('qty'));

        $b = Bundle::firstOrFail();
        $this->post(route('bundles.scan'), ['bundle_no' => $b->bundle_no, 'line_id' => $this->line->id])->assertSessionHasNoErrors();
        $this->assertSame('input', $b->fresh()->status);
        $this->assertSame((int) $b->qty, (int) ProductionEntry::where('stage', 'sewing_input')->sum('qty'));
        // a second scan of the same card is refused
        $this->post(route('bundles.scan'), ['bundle_no' => $b->bundle_no, 'line_id' => $this->line->id])->assertSessionHasErrors('bundle_no');
        $this->get(route('cuttings.cards', $c))->assertOk()->assertSee($b->bundle_no);
    }

    public function test_line_plan_hourly_output_and_qc(): void
    {
        $date = today()->toDateString();
        $this->post(route('line-plans.save'), ['date' => $date, 'plans' => [$this->line->id => ['order_id' => $this->order->id, 'operators' => 30, 'helpers' => 6, 'working_hours' => 10, 'smv' => '', 'hourly_target' => '']]])->assertRedirect();
        $plan = LinePlan::firstOrFail();
        $this->assertEquals(12, (float) $plan->smv);            // taken from the style
        $this->assertSame(P::suggestedTarget(30, 12), (int) $plan->hourly_target);

        foreach ([1 => 80, 2 => 100] as $h => $q) {
            $this->post(route('production.hourly.save'), ['line_id' => $this->line->id, 'order_id' => $this->order->id, 'date' => $date, 'hour' => $h, 'qty' => $q])->assertRedirect();
        }
        // re-entering an hour replaces it
        $this->post(route('production.hourly.save'), ['line_id' => $this->line->id, 'order_id' => $this->order->id, 'date' => $date, 'hour' => 2, 'qty' => 90])->assertRedirect();
        $this->assertSame(170, (int) HourlyOutput::sum('qty'));
        $this->assertSame('in_production', $this->order->fresh()->status);

        $day = P::lineDay(today())->firstWhere('line.id', $this->line->id);
        $this->assertSame(170, $day->output);
        // 170 × 12 ÷ (36 × 2 h × 60) = 47.2 %
        $this->assertEquals(47.2, $day->efficiency);

        $this->post(route('qc.store'), ['type' => 'endline', 'line_id' => $this->line->id, 'order_id' => $this->order->id, 'date' => $date, 'checked_qty' => 200, 'defects' => [1 => 5, 2 => 3]])->assertRedirect();
        $this->assertSame(8, (int) QcInspection::firstOrFail()->defect_qty);
        $this->assertEquals(4.0, P::lineDay(today())->firstWhere('line.id', $this->line->id)->dhu);

        $this->post(route('final-inspections.store'), ['order_id' => $this->order->id, 'date' => $date, 'lot_qty' => 1000, 'aql' => '2.5', 'found_critical' => 0, 'found_major' => 6, 'found_minor' => 0])->assertRedirect();
        $f = FinalInspection::firstOrFail();
        $this->assertSame([80, 5, 'fail'], [(int) $f->sample_size, (int) $f->accept_no, $f->result]); // lot 1,000 → J, n 80, Ac 5
        $this->get(route('final-inspections.show', $f))->assertOk();

        foreach (['production.wip', 'production.hourly', 'production.entries', 'line-plans.index', 'cuttings.index', 'cuttings.create', 'qc.index', 'final-inspections.index'] as $r) {
            $this->get(route($r))->assertOk();
        }
        $this->get(route('cuttings.create', ['order_id' => $this->order->id]))->assertOk()->assertSee('Navy');
    }
}
