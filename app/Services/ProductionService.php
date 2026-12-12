<?php

namespace App\Services;

use App\Models\Bundle;
use App\Models\Cutting;
use App\Models\HourlyOutput;
use App\Models\Line;
use App\Models\LinePlan;
use App\Models\Order;
use App\Models\ProductionEntry;
use App\Models\QcInspection;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ProductionService
{
    public const STAGES = ['sewing_input' => 'Sewing input', 'finishing' => 'Finishing', 'ironing' => 'Ironing', 'packing' => 'Packing'];

    /** Hourly target for a plan: operators × 60 ÷ SMV × target efficiency. */
    public static function suggestedTarget(int $operators, float $smv, ?float $effPct = null): int
    {
        $eff = $effPct ?? (float) setting('line_target_efficiency', 65);

        return $smv > 0 ? (int) floor($operators * 60 / $smv * $eff / 100) : 0;
    }

    /**
     * Line efficiency % = produced minutes ÷ available minutes × 100.
     * Produced = output × SMV; available = (operators + helpers) × hours worked × 60.
     * Hours worked counts the hours that have an entry (so a running day isn't under-stated), but never more than the plan.
     */
    public static function efficiency(int $output, float $smv, int $manpower, float $hours): float
    {
        $avail = $manpower * $hours * 60;

        return $avail > 0 ? round($output * $smv / $avail * 100, 1) : 0.0;
    }

    public static function dhu(int $defects, int $checked): float
    {
        return $checked > 0 ? round($defects / $checked * 100, 2) : 0.0;
    }

    /** One row per line for a day: plan, output by hour, efficiency, DHU. */
    public static function lineDay(Carbon $date, ?int $unitId = null): Collection
    {
        $lines = Line::query()->when($unitId, fn ($q) => $q->where('unit_id', $unitId))->orderBy('name')->get();
        $plans = LinePlan::with('order.style')->whereDate('date', $date)->get()->groupBy('line_id');
        $outs = HourlyOutput::whereDate('date', $date)->get()->groupBy('line_id');
        $qc = QcInspection::whereDate('date', $date)->selectRaw('line_id, sum(checked_qty) c, sum(defect_qty) d')->groupBy('line_id')->get()->keyBy('line_id');

        return $lines->map(function ($line) use ($plans, $outs, $qc) {
            $plan = $plans[$line->id] ?? collect();
            $out = $outs[$line->id] ?? collect();
            $p = $plan->first();
            $hours = $out->pluck('hour')->unique()->count();
            $planHours = (float) ($p->working_hours ?? 0);
            $output = (int) $out->sum('qty');
            $target = (int) $plan->sum('hourly_target');
            $smv = (float) ($p->smv ?? 0);
            $man = (int) (($p->operators ?? 0) + ($p->helpers ?? 0));
            $byHour = $out->groupBy('hour')->map(fn ($g) => (int) $g->sum('qty'));

            return (object) [
                'line' => $line, 'plan' => $p, 'orders' => $plan->pluck('order'), 'target_hour' => $target, 'target_day' => (int) round($target * $planHours),
                'output' => $output, 'hours' => $hours, 'by_hour' => $byHour,
                'efficiency' => static::efficiency($output, $smv, $man, min($hours ?: $planHours, $planHours ?: $hours)),
                'achieve' => $target && $hours ? round($output / ($target * $hours) * 100, 1) : 0,
                'dhu' => isset($qc[$line->id]) ? static::dhu((int) $qc[$line->id]->d, (int) $qc[$line->id]->c) : null,
            ];
        });
    }

    /** Cut → input → sewn → finished → packed for each order. */
    public static function wip(Collection $orders): Collection
    {
        $ids = $orders->pluck('id');
        $cut = Cutting::whereIn('order_id', $ids)->selectRaw('order_id, sum(total_qty) q')->groupBy('order_id')->pluck('q', 'order_id');
        $sewn = HourlyOutput::whereIn('order_id', $ids)->selectRaw('order_id, sum(qty) q')->groupBy('order_id')->pluck('q', 'order_id');
        $stages = ProductionEntry::whereIn('order_id', $ids)->selectRaw('order_id, stage, sum(qty) q')->groupBy('order_id', 'stage')->get()->groupBy('order_id');
        $shipped = class_exists(\App\Models\Shipment::class)
            ? \App\Models\Shipment::whereIn('order_id', $ids)->whereNotNull('ex_factory_date')->selectRaw('order_id, sum(quantity) q')->groupBy('order_id')->pluck('q', 'order_id') : collect();

        return $orders->map(function ($o) use ($cut, $sewn, $stages, $shipped) {
            $st = ($stages[$o->id] ?? collect())->pluck('q', 'stage');
            $r = (object) ['order' => $o, 'qty' => (int) $o->quantity, 'cut' => (int) ($cut[$o->id] ?? 0), 'input' => (int) ($st['sewing_input'] ?? 0),
                'sewn' => (int) ($sewn[$o->id] ?? 0), 'finished' => (int) ($st['finishing'] ?? 0), 'packed' => (int) ($st['packing'] ?? 0), 'shipped' => (int) ($shipped[$o->id] ?? 0)];
            $r->wip_cut = max(0, $r->cut - $r->input);       // cut, waiting for sewing
            $r->wip_sew = max(0, $r->input - $r->sewn);      // in the lines
            $r->wip_fin = max(0, $r->sewn - $r->packed);     // in finishing
            $r->pct = $r->qty ? min(100, round($r->packed / $r->qty * 100)) : 0;

            return $r;
        });
    }

    /** Lay a cutting and split it into numbered bundles. */
    public static function makeBundles(Cutting $c): void
    {
        DB::transaction(function () use ($c) {
            $c->bundles()->delete();
            $seq = 0;
            $total = 0;
            foreach ((array) $c->ratio as $size => $ratio) {
                $qty = (int) $c->plies * (int) $ratio;
                $total += $qty;
                while ($qty > 0) {
                    $q = min($qty, max(1, (int) $c->bundle_size));
                    Bundle::create(['cutting_id' => $c->id, 'order_id' => $c->order_id, 'bundle_no' => 'B'.$c->id.'-'.str_pad((string) ++$seq, 3, '0', STR_PAD_LEFT),
                        'color' => $c->color, 'size' => (string) $size, 'qty' => $q, 'status' => 'cut']);
                    $qty -= $q;
                }
            }
            $c->update(['total_qty' => $total]);
        });
    }

    /** Lots from ISO 2859-1, general inspection level II, single sampling, normal (simplified, arrows resolved as most apparel buyers use it). */
    public const AQL_SAMPLE = [[8, 2], [15, 3], [25, 5], [50, 8], [90, 13], [150, 20], [280, 32], [500, 50], [1200, 80], [3200, 125], [10000, 200], [35000, 315], [150000, 500], [500000, 800], [PHP_INT_MAX, 1250]];

    public const AQL_ACCEPT = [
        '1.0' => [2 => 0, 3 => 0, 5 => 0, 8 => 0, 13 => 0, 20 => 0, 32 => 1, 50 => 1, 80 => 2, 125 => 3, 200 => 5, 315 => 7, 500 => 10, 800 => 14, 1250 => 21],
        '1.5' => [2 => 0, 3 => 0, 5 => 0, 8 => 0, 13 => 0, 20 => 1, 32 => 1, 50 => 2, 80 => 3, 125 => 5, 200 => 7, 315 => 10, 500 => 14, 800 => 21, 1250 => 21],
        '2.5' => [2 => 0, 3 => 0, 5 => 0, 8 => 0, 13 => 1, 20 => 1, 32 => 2, 50 => 3, 80 => 5, 125 => 7, 200 => 10, 315 => 14, 500 => 21, 800 => 21, 1250 => 21],
        '4.0' => [2 => 0, 3 => 0, 5 => 0, 8 => 1, 13 => 1, 20 => 2, 32 => 3, 50 => 5, 80 => 7, 125 => 10, 200 => 14, 315 => 21, 500 => 21, 800 => 21, 1250 => 21],
        '6.5' => [2 => 0, 3 => 0, 5 => 1, 8 => 1, 13 => 2, 20 => 3, 32 => 5, 50 => 7, 80 => 10, 125 => 14, 200 => 21, 315 => 21, 500 => 21, 800 => 21, 1250 => 21],
    ];

    public static function aqlPlan(int $lot, string $aql = '2.5', string $minorAql = '4.0'): array
    {
        $n = collect(self::AQL_SAMPLE)->first(fn ($r) => $lot <= $r[0])[1];
        $n = min($n, max($lot, 2));
        $key = collect(array_keys(self::AQL_ACCEPT[$aql]))->first(fn ($k) => $k >= $n) ?? 1250;
        $ac = self::AQL_ACCEPT[$aql][$key];
        $acMinor = self::AQL_ACCEPT[$minorAql][$key];

        return ['sample' => $n, 'accept' => $ac, 'reject' => $ac + 1, 'minor_accept' => $acMinor, 'minor_reject' => $acMinor + 1];
    }

    /** Pass when no critical defect, majors within Ac at the chosen AQL and minors within Ac at 4.0. */
    public static function aqlResult(int $lot, string $aql, int $critical, int $major, int $minor): array
    {
        $p = static::aqlPlan($lot, $aql);
        $p['result'] = ($critical === 0 && $major <= $p['accept'] && $minor <= $p['minor_accept']) ? 'pass' : 'fail';

        return $p;
    }

    public static function runningOrders(): Collection
    {
        return Order::with('style', 'buyer')->whereIn('status', ['confirmed', 'in_production'])->orderBy('shipment_date')->get();
    }
}
