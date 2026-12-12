<?php

namespace Database\Seeders\Demo;

use App\Models\Bundle;
use App\Models\Carton;
use App\Models\Cutting;
use App\Models\DefectType;
use App\Models\FinalInspection;
use App\Models\HourlyOutput;
use App\Models\Line;
use App\Models\LinePlan;
use App\Models\Order;
use App\Models\ProductionEntry;
use App\Models\QcInspection;
use App\Services\ProductionService as P;
use Carbon\Carbon;

/**
 * Two running orders: the one shipping soonest is nearly sewn on two lines, the next one runs on three lines.
 * Line plans, hourly output, cutting lays with bundles, sewing input, finishing/packing, end-line QC, cartons and a final inspection.
 */
class ProductionSeeder
{
    protected int $cid;

    protected function make(string $cls, array $a)
    {
        return $cls::withoutGlobalScopes()->create($a + ['company_id' => $this->cid]);
    }

    public function runFor(int $cid): void
    {
        $this->cid = $cid;
        $orders = Order::withoutGlobalScopes()->where('company_id', $cid)->with('style', 'breakdowns')->orderBy('shipment_date')->get();
        if ($orders->count() < 2) {
            return;
        }
        [$first, $second] = [$orders[0], $orders[1]];
        $lines = Line::withoutGlobalScopes()->where('company_id', $cid)->orderBy('name')->get();
        $defects = DefectType::withoutGlobalScopes()->where('company_id', $cid)->get();
        $sewn = [$first->id => 0, $second->id => 0];

        // working days (Friday is the weekly holiday). Lines 1-2 ran the first order for seven days and moved to
        // the second order today; lines 3-5 started the second order two days ago.
        $days = [];
        for ($d = today()->subDays(16); $d->lte(today()); $d->addDay()) {
            if (! $d->isFriday()) {
                $days[] = $d->copy();
            }
        }
        $last = count($days) - 1;
        foreach ($days as $idx => $day) {
            $isToday = $day->isToday();
            foreach ($lines as $i => $line) {
                if ($i < 2) {
                    $order = $idx === $last ? $second : ($idx >= $last - 7 ? $first : null);
                } else {
                    $order = $idx >= $last - 2 ? $second : null;
                }
                if (! $order) {
                    continue;
                }
                $ops = 28 + ($i % 3);
                $smv = (float) $order->style->smv;
                $target = P::suggestedTarget($ops, $smv);
                $this->make(LinePlan::class, ['line_id' => $line->id, 'order_id' => $order->id, 'date' => $day->toDateString(), 'operators' => $ops, 'helpers' => 6,
                    'working_hours' => 10, 'smv' => $smv, 'hourly_target' => $target]);
                $hours = $isToday ? 6 : 10;
                $skill = [0.98, 0.9, 0.84, 0.93, 0.78][$i % 5];
                $dayOut = 0;
                $dayDef = 0;
                for ($h = 1; $h <= $hours; $h++) {
                    $warm = $h === 1 ? 0.7 : ($h === 6 ? 0.85 : 1); // slow first hour and after lunch
                    $q = (int) round($target * $skill * $warm * mt_rand(88, 112) / 100);
                    $def = (int) round($q * mt_rand(15, 55) / 1000);
                    $this->make(HourlyOutput::class, ['line_id' => $line->id, 'order_id' => $order->id, 'date' => $day->toDateString(), 'hour' => $h, 'qty' => $q, 'defect_qty' => $def]);
                    $dayOut += $q;
                    $dayDef += $def;
                }
                $sewn[$order->id] += $dayOut;
                // end-line QC: every piece checked, defects split across types
                $checked = $dayOut + $dayDef;
                $split = [];
                $left = $dayDef;
                foreach ($defects->shuffle()->take(4) as $k => $t) {
                    $n = $k === 3 ? $left : (int) floor($left * [0.45, 0.5, 0.6][$k] ?? 0);
                    if ($n > 0 && $t->severity !== 'critical') {
                        $split[$t->id] = $n;
                        $left -= $n;
                    }
                }
                if ($left > 0) {
                    $id = $defects->firstWhere('severity', '!=', 'critical')->id;
                    $split[$id] = ($split[$id] ?? 0) + $left;
                }
                $this->make(QcInspection::class, ['type' => 'endline', 'line_id' => $line->id, 'order_id' => $order->id, 'date' => $day->toDateString(), 'checked_qty' => $checked,
                    'defect_qty' => array_sum($split), 'rework_qty' => (int) round(array_sum($split) * 0.92), 'reject_qty' => (int) round(array_sum($split) * 0.03), 'defects' => $split]);
            }
        }

        // cutting: lays per colour, 2 pcs of each size per ply
        foreach ([$first->id => 1.01, $second->id => min(1.0, ($sewn[$second->id] + 900) / max(1, $second->quantity))] as $oid => $share) {
            $order = $orders->firstWhere('id', $oid);
            $sizes = $order->breakdowns->pluck('size')->unique()->values();
            $byColor = $order->breakdowns->groupBy('color');
            $lay = 0;
            foreach ($byColor as $color => $rows) {
                $need = (int) ceil($rows->sum('quantity') * $share);
                $perPly = $sizes->count() * 2;
                $plies = 60;
                $d = today()->subDays($oid === $first->id ? 13 : 5)->addDays($lay);
                while ($need > 0) {
                    $p = min($plies, (int) ceil($need / $perPly));
                    $c = $this->make(Cutting::class, ['order_id' => $oid, 'cutting_no' => 'CUT-'.$d->format('ym').'-'.str_pad((string) (Cutting::withoutGlobalScopes()->count() + 1), 4, '0', STR_PAD_LEFT),
                        'date' => $d->toDateString(), 'color' => $color, 'lay_no' => ++$lay, 'marker_length' => round(1.1 * $sizes->count(), 2), 'plies' => $p,
                        'ratio' => $sizes->mapWithKeys(fn ($s) => [$s => 2])->all(), 'bundle_size' => 20, 'total_qty' => 0]);
                    P::makeBundles($c);
                    $need -= $p * $perPly;
                    $d->addDay();
                }
            }
        }

        // sewing input: bundles given to lines, enough for what was sewn plus a working buffer
        foreach ([$first->id => 250, $second->id => 900] as $oid => $buffer) {
            $want = $sewn[$oid] + $buffer;
            $given = 0;
            $bundles = Bundle::where('order_id', $oid)->orderBy('id')->get();
            $byDay = [];
            foreach ($bundles as $k => $b) {
                if ($given >= $want) {
                    break;
                }
                $b->update(['status' => 'input']);
                $given += $b->qty;
                $byDay[(int) floor($k / max(1, intdiv($bundles->count(), 10)))] = ($byDay[(int) floor($k / max(1, intdiv($bundles->count(), 10)))] ?? 0) + $b->qty;
            }
            $planDays = LinePlan::withoutGlobalScopes()->where('order_id', $oid)->orderBy('date')->pluck('date')->unique()->values();
            foreach ($byDay as $k => $q) {
                $date = $planDays[min($k, max(0, $planDays->count() - 1))] ?? today();
                $this->make(ProductionEntry::class, ['order_id' => $oid, 'stage' => 'sewing_input', 'date' => Carbon::parse($date)->toDateString(), 'qty' => $q, 'note' => 'Bundles (demo)']);
            }
        }

        // finishing and packing lag a day or two behind sewing
        foreach ([$first->id => [0.96, 0.9], $second->id => [0.7, 0.45]] as $oid => [$fin, $pack]) {
            $daily = HourlyOutput::withoutGlobalScopes()->where('order_id', $oid)->whereDate('date', '<', today())->selectRaw('date, sum(qty) q')->groupBy('date')->orderBy('date')->get();
            foreach ($daily as $row) {
                $d = Carbon::parse($row->date)->addDay();
                $d->isFriday() && $d->addDay();
                if ($d->gt(today())) {
                    continue;
                }
                $this->make(ProductionEntry::class, ['order_id' => $oid, 'stage' => 'finishing', 'date' => $d->toDateString(), 'qty' => (int) round($row->q * $fin)]);
                $this->make(ProductionEntry::class, ['order_id' => $oid, 'stage' => 'packing', 'date' => $d->toDateString(), 'qty' => (int) round($row->q * $pack)]);
            }
            Order::withoutGlobalScopes()->where('id', $oid)->update(['status' => 'in_production']);
        }

        // cartons and a final inspection for the order that ships first
        $packed = (int) ProductionEntry::withoutGlobalScopes()->where('order_id', $first->id)->where('stage', 'packing')->sum('qty');
        $sizes = $first->breakdowns->pluck('size')->unique()->values();
        $per = $sizes->count() * 6;
        $from = 1;
        foreach ($first->breakdowns->pluck('color')->unique() as $k => $color) {
            $n = (int) floor($packed / $per / 3);
            if ($n < 1) {
                continue;
            }
            $this->make(Carton::class, ['order_id' => $first->id, 'carton_from' => $from, 'carton_to' => $from + $n - 1, 'color' => $color,
                'size_ratio' => $sizes->map(fn ($s) => $s.'×6')->join(' '), 'pcs_per_carton' => $per, 'net_weight' => round($per * 0.21, 2), 'gross_weight' => round($per * 0.21 + 1.1, 2), 'cbm' => 0.072]);
            $from += $n;
        }
        $lot = (int) floor($packed / 100) * 100;
        $plan = P::aqlResult($lot, '2.5', 0, 4, 6);
        $this->make(FinalInspection::class, ['order_id' => $first->id, 'date' => today()->subDay()->toDateString(), 'lot_qty' => $lot, 'aql' => 2.5, 'sample_size' => $plan['sample'],
            'accept_no' => $plan['accept'], 'reject_no' => $plan['reject'], 'found_critical' => 0, 'found_major' => 4, 'found_minor' => 6, 'result' => $plan['result'],
            'inspector' => 'Third-party QA', 'remarks' => 'Pre-final on packed cartons. Measurements within tolerance.']);
    }
}
