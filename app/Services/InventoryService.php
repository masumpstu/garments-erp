<?php

namespace App\Services;

use App\Models\Grn;
use App\Models\Item;
use App\Models\PurchaseOrder;
use App\Models\StockIssue;
use App\Models\StockMove;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventoryService
{
    public const STORES = ['fabric' => 'Fabric store', 'trims' => 'Trims store', 'general' => 'General store'];

    /** Next document number like GRN-2612-0007 (per company, per month). */
    public static function nextNo(string $cls, string $field, string $prefix): string
    {
        $base = $prefix.'-'.now()->format('ym').'-';
        $last = $cls::where($field, 'like', $base.'%')->orderByDesc($field)->value($field);
        $n = $last ? ((int) substr($last, strlen($base))) + 1 : 1;

        return $base.str_pad((string) $n, 4, '0', STR_PAD_LEFT);
    }

    public static function balance(int $itemId, string $store, ?int $orderId = null, bool $orderScoped = false): float
    {
        $q = StockMove::where('item_id', $itemId)->where('store', $store);
        if ($orderScoped) {
            $orderId ? $q->where('order_id', $orderId) : $q->whereNull('order_id');
        }

        return round((float) $q->sum('qty'), 2);
    }

    public static function move(array $a): StockMove
    {
        return StockMove::create($a + ['date' => today()->toDateString(), 'rate' => 0]);
    }

    /** Post a GRN: stock in, and update the PO's received quantities and status. */
    public static function postGrn(Grn $grn): void
    {
        DB::transaction(function () use ($grn) {
            $total = 0;
            foreach ($grn->lines as $l) {
                static::move(['company_id' => $grn->company_id, 'item_id' => $l->item_id, 'order_id' => $grn->order_id, 'store' => $grn->store, 'date' => $grn->date->toDateString(), 'type' => 'grn',
                    'qty' => $l->qty, 'rate' => $l->rate, 'ref_type' => 'grn', 'ref_id' => $grn->id, 'note' => $grn->grn_no]);
                $total += $l->qty * $l->rate;
                if ($l->po_line_id) {
                    \App\Models\PurchaseOrderLine::where('id', $l->po_line_id)->increment('received_qty', $l->qty);
                }
            }
            $grn->update(['total' => round($total, 2)]);
            if ($grn->purchase_order_id) {
                static::refreshPoStatus(PurchaseOrder::find($grn->purchase_order_id));
            }
            AccountingService::postGrn($grn->fresh());
        });
    }

    public static function refreshPoStatus(?PurchaseOrder $po): void
    {
        if (! $po || in_array($po->status, ['draft', 'cancelled'])) {
            return;
        }
        $lines = $po->lines()->get();
        $rec = $lines->sum('received_qty');
        $status = $rec <= 0 ? 'approved' : ($lines->every(fn ($l) => $l->received_qty >= $l->qty) ? 'received' : 'partial');
        $po->update(['status' => $status]);
    }

    /** Post an issue / return / transfer. Issue and transfer may not take a store below zero. */
    public static function postIssue(StockIssue $doc): void
    {
        DB::transaction(function () use ($doc) {
            foreach ($doc->lines as $l) {
                $item = Item::find($l->item_id);
                $base = ['company_id' => $doc->company_id, 'item_id' => $l->item_id, 'order_id' => $doc->order_id, 'date' => $doc->date->toDateString(), 'ref_type' => 'issue', 'ref_id' => $doc->id, 'note' => $doc->issue_no];
                if (in_array($doc->type, ['issue', 'transfer'])) {
                    $have = static::balance($l->item_id, $doc->store);
                    if ($have + 0.0001 < (float) $l->qty) {
                        throw ValidationException::withMessages(['lines' => __(':item: only :have in stock, :need asked.', ['item' => $item?->name, 'have' => n($have, 2), 'need' => n($l->qty, 2)])]);
                    }
                }
                match ($doc->type) {
                    'issue' => static::move($base + ['store' => $doc->store, 'type' => 'issue', 'qty' => -$l->qty, 'note' => $doc->issue_no.' → '.$doc->department]),
                    'return' => static::move($base + ['store' => $doc->store, 'type' => 'return', 'qty' => $l->qty, 'note' => $doc->issue_no.' ← '.$doc->department]),
                    'transfer' => [
                        static::move($base + ['store' => $doc->store, 'type' => 'transfer_out', 'qty' => -$l->qty]),
                        static::move($base + ['store' => $doc->to_store, 'type' => 'transfer_in', 'qty' => $l->qty]),
                    ],
                };
            }
            AccountingService::postIssue($doc);
        });
    }

    /** Items whose total stock is at or below the re-order level. */
    public static function lowStock()
    {
        $bal = StockMove::selectRaw('item_id, sum(qty) as bal')->groupBy('item_id')->pluck('bal', 'item_id');

        return Item::where('reorder_level', '>', 0)->orderBy('name')->get()->map(fn ($i) => tap($i, fn ($i) => $i->balance = round((float) ($bal[$i->id] ?? 0), 2)))
            ->filter(fn ($i) => $i->balance <= (float) $i->reorder_level)->values();
    }
}
