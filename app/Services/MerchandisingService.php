<?php

namespace App\Services;

use App\Models\BomItem;
use App\Models\Costing;
use App\Models\Item;
use App\Models\Order;
use App\Models\TnaTask;
use App\Models\TnaTemplate;
use Carbon\Carbon;

class MerchandisingService
{
    /** Cost of one material line per dozen, wastage included. */
    public static function lineCost(array $l): float
    {
        return round((float) ($l['consumption'] ?? 0) * (1 + (float) ($l['wastage'] ?? 0) / 100) * (float) ($l['rate'] ?? 0), 4);
    }

    /** Recalculate the per-dozen totals of a costing sheet from its lines. */
    public static function totals(Costing $c, Order $o): array
    {
        $fabric = collect($c->fabrics ?? [])->sum(fn ($l) => static::lineCost($l));
        $trims = collect($c->trims ?? [])->sum(fn ($l) => static::lineCost($l));
        $fobDz = round((float) $o->fob * 12, 4);
        $processing = (float) $c->cm_per_dozen + (float) $c->wash_per_dozen + (float) $c->print_per_dozen + (float) $c->embroidery_per_dozen + (float) $c->others_per_dozen;
        $commercial = round($fobDz * (float) $c->commercial_pct / 100, 4);
        $commission = round($fobDz * (float) $c->commission_pct / 100, 4);
        $total = round($fabric + $trims + $processing + $commercial + $commission, 4);
        $profit = round($fobDz - $total, 4);

        return [
            'fabric' => round($fabric, 4), 'trims' => round($trims, 4), 'processing' => round($processing, 4), 'commercial' => $commercial, 'commission' => $commission,
            'total_cost_per_dozen' => $total, 'fob_per_dozen' => $fobDz, 'profit_per_dozen' => $profit,
            'profit_pct' => $fobDz > 0 ? round($profit / $fobDz * 100, 2) : 0,
            'order_value' => round((float) $o->fob * $o->quantity, 2), 'order_profit' => round($profit * $o->quantity / 12, 2),
        ];
    }

    /** Bill of materials from the costing lines: required = order dozens × consumption × (1 + wastage). */
    public static function generateBom(Order $o): int
    {
        $c = $o->costing;
        if (! $c) {
            return 0;
        }
        $o->bomItems()->delete();
        $dozens = $o->quantity / 12;
        $items = Item::get()->keyBy(fn ($i) => mb_strtolower(trim($i->name)));
        $n = 0;
        foreach (['fabric' => $c->fabrics ?? [], 'trims' => $c->trims ?? []] as $cat => $lines) {
            foreach ($lines as $l) {
                if (empty($l['description'])) {
                    continue;
                }
                $item = ! empty($l['item_id']) ? Item::find($l['item_id']) : ($items[mb_strtolower(trim($l['description']))] ?? null);
                BomItem::create([
                    'order_id' => $o->id, 'item_id' => $item?->id, 'category' => $cat, 'description' => $l['description'], 'uom' => $l['uom'] ?? ($item?->uom ?? 'pcs'),
                    'consumption_per_dozen' => (float) ($l['consumption'] ?? 0), 'wastage_pct' => (float) ($l['wastage'] ?? 0),
                    'required_qty' => round($dozens * (float) ($l['consumption'] ?? 0) * (1 + (float) ($l['wastage'] ?? 0) / 100), 2),
                    'rate' => (float) ($l['rate'] ?? 0),
                ]);
                $n++;
            }
        }

        return $n;
    }

    /** TNA plan from a template; tasks dated from the order date forwards or the shipment date backwards. */
    public static function generateTna(Order $o, ?TnaTemplate $t = null): int
    {
        $t ??= $o->tnaTemplate;
        if (! $t) {
            return 0;
        }
        $o->tnaTasks()->whereNull('actual_date')->delete();
        $done = $o->tnaTasks()->pluck('task')->map(fn ($x) => mb_strtolower($x))->all();
        $n = 0;
        foreach (array_values($t->tasks ?? []) as $i => $task) {
            if (empty($task['task']) || in_array(mb_strtolower($task['task']), $done, true)) {
                continue;
            }
            $days = (int) ($task['days'] ?? 0);
            $due = ($task['base'] ?? 'order') === 'shipment' ? $o->shipment_date->copy()->subDays($days) : $o->order_date->copy()->addDays($days);
            $dur = max(1, (int) ($task['duration'] ?? 1));
            TnaTask::create(['order_id' => $o->id, 'sort' => $i + 1, 'task' => $task['task'], 'responsible' => $task['responsible'] ?? null,
                'planned_start' => $due->copy()->subDays($dur - 1)->toDateString(), 'planned_date' => $due->toDateString(), 'status' => 'pending']);
            $n++;
        }

        return $n;
    }

    /** Status of a TNA task as of today: done, done_late, delayed, due_soon, pending. */
    public static function tnaState(TnaTask $t): string
    {
        if ($t->actual_date) {
            return $t->actual_date->gt($t->planned_date) ? 'done_late' : 'done';
        }
        if ($t->planned_date->lt(today())) {
            return 'delayed';
        }

        return $t->planned_date->lte(today()->addDays((int) setting('tna_alert_days', 3))) ? 'due_soon' : 'pending';
    }

    public static function delayedTasks()
    {
        return TnaTask::whereNull('actual_date')->where('planned_date', '<', today()->toDateString())
            ->whereHas('order', fn ($q) => $q->whereNotIn('status', ['shipped', 'cancelled', 'closed']));
    }

    public static function defaultTemplateTasks(): array
    {
        $rows = [
            ['Order confirmation & PO received', 'order', 0, 1, 'Merchandiser'],
            ['Lab dip / strike-off submission', 'order', 7, 5, 'Merchandiser'],
            ['Lab dip approval', 'order', 14, 3, 'Buyer'],
            ['Fit sample submission', 'order', 15, 7, 'Sample room'],
            ['Fit sample approval', 'order', 25, 3, 'Buyer'],
            ['Fabric booking', 'order', 10, 3, 'Merchandiser'],
            ['Trims booking', 'order', 15, 3, 'Merchandiser'],
            ['BTB LC opening', 'order', 20, 3, 'Commercial'],
            ['Fabric in-house', 'shipment', 45, 5, 'Store'],
            ['Trims in-house', 'shipment', 40, 5, 'Store'],
            ['PP sample approval', 'shipment', 38, 5, 'QA'],
            ['PP meeting', 'shipment', 33, 1, 'Production'],
            ['Cutting start', 'shipment', 30, 3, 'Cutting'],
            ['Sewing start', 'shipment', 27, 1, 'Production'],
            ['Sewing complete', 'shipment', 10, 17, 'Production'],
            ['Finishing & packing complete', 'shipment', 5, 7, 'Finishing'],
            ['Final inspection', 'shipment', 3, 1, 'QA'],
            ['Ex-factory', 'shipment', 1, 1, 'Commercial'],
        ];

        return array_map(fn ($r) => ['task' => $r[0], 'base' => $r[1], 'days' => $r[2], 'duration' => $r[3], 'responsible' => $r[4]], $rows);
    }

    public static function parseBreakdown(?string $json): array
    {
        $rows = [];
        foreach ((array) json_decode((string) $json, true) as $r) {
            $q = (int) ($r['qty'] ?? 0);
            if ($q > 0 && trim((string) ($r['color'] ?? '')) !== '' && trim((string) ($r['size'] ?? '')) !== '') {
                $rows[] = ['color' => mb_substr(trim($r['color']), 0, 100), 'size' => mb_substr(trim($r['size']), 0, 20), 'quantity' => $q];
            }
        }

        return $rows;
    }

    public static function daysLeft(Order $o): int
    {
        return (int) round(today()->diffInDays($o->shipment_date->copy()->startOfDay(), false));
    }

    public static function monthOf($d): Carbon
    {
        return Carbon::parse($d)->startOfMonth();
    }
}
