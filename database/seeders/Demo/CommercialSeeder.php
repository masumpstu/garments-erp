<?php

namespace Database\Seeders\Demo;

use App\Models\AccountHead;
use App\Models\Carton;
use App\Models\CommercialInvoice;
use App\Models\ExportLc;
use App\Models\Order;
use App\Models\ProformaInvoice;
use App\Models\Shipment;
use App\Services\AccountingService;

/** Export LC, PI per order, one shipped invoice with its packing list, and a few manual vouchers. */
class CommercialSeeder
{
    protected int $cid;

    protected function make(string $cls, array $a)
    {
        return $cls::withoutGlobalScopes()->create($a + ['company_id' => $this->cid]);
    }

    public function runFor(int $cid): void
    {
        $this->cid = $cid;
        $orders = Order::withoutGlobalScopes()->where('company_id', $cid)->with('style')->orderBy('shipment_date')->get();
        $banks = ['Dutch-Bangla Bank PLC', 'Eastern Bank PLC', 'BRAC Bank PLC'];
        foreach ($orders as $i => $o) {
            $value = round($o->quantity * (float) $o->fob, 2);
            $lc = $this->make(ExportLc::class, ['buyer_id' => $o->buyer_id, 'lc_no' => 'EXP-LC-'.(26100 + $i * 37), 'bank' => $banks[$i % 3],
                'issue_date' => $o->order_date->copy()->addDays(10)->toDateString(), 'last_shipment_date' => $o->shipment_date->toDateString(),
                'expiry_date' => $o->shipment_date->copy()->addDays(21)->toDateString(), 'value' => $value, 'currency' => $o->currency, 'status' => 'open']);
            $this->make(ProformaInvoice::class, ['buyer_id' => $o->buyer_id, 'order_id' => $o->id, 'export_lc_id' => $lc->id, 'pi_no' => 'PI-'.$o->po_no,
                'date' => $o->order_date->toDateString(), 'quantity' => $o->quantity, 'unit_price' => $o->fob, 'currency' => $o->currency,
                'terms' => "Payment: irrevocable LC at sight.\nShipment: FOB Chattogram.\nTolerance: 3% more or less in quantity and value."]);
            $o->lc = $lc;
        }

        // first order: the packed cartons ship as a part shipment
        $first = $orders->first();
        $cartons = Carton::withoutGlobalScopes()->where('order_id', $first->id)->get();
        if ($cartons->isNotEmpty()) {
            $n = fn ($c) => $c->carton_to - $c->carton_from + 1;
            $qty = $cartons->sum(fn ($c) => $n($c) * $c->pcs_per_carton);
            $date = today()->subDays(2);
            $date->isFriday() && $date->subDay();
            $country = \App\Models\Buyer::withoutGlobalScopes()->find($first->buyer_id)?->country;
            $port = ['Germany' => 'Hamburg, Germany', 'Canada' => 'Vancouver, Canada', 'USA' => 'Los Angeles, USA', 'United Kingdom' => 'Felixstowe, UK', 'UK' => 'Felixstowe, UK', 'Spain' => 'Valencia, Spain'][$country] ?? ($country ?: 'Hamburg, Germany');
            $ci = $this->make(CommercialInvoice::class, ['buyer_id' => $first->buyer_id, 'export_lc_id' => $first->lc->id, 'order_id' => $first->id,
                'invoice_no' => 'CI-'.$date->format('ym').'-001', 'date' => $date->toDateString(), 'exp_no' => 'EXP-'.$date->format('ymd').'-0412', 'vessel' => 'MV Kota Sejati V.112',
                'port_of_loading' => 'Chattogram', 'destination' => $port, 'quantity' => $qty, 'unit_price' => $first->fob, 'currency' => $first->currency,
                'cartons' => $cartons->sum($n), 'net_weight' => $cartons->sum(fn ($c) => $n($c) * $c->net_weight), 'gross_weight' => $cartons->sum(fn ($c) => $n($c) * $c->gross_weight)]);
            $this->make(Shipment::class, ['order_id' => $first->id, 'planned_date' => $date->toDateString(), 'ex_factory_date' => $date->toDateString(), 'mode' => 'sea',
                'quantity' => $qty, 'commercial_invoice_id' => $ci->id, 'status' => 'shipped', 'remarks' => 'Part shipment']);
            $this->make(Shipment::class, ['order_id' => $first->id, 'planned_date' => $first->shipment_date->toDateString(), 'mode' => 'sea',
                'quantity' => max(0, $first->quantity - $qty), 'status' => 'booked', 'remarks' => 'Balance quantity']);
        }
        foreach ($orders->slice(1) as $o) {
            $this->make(Shipment::class, ['order_id' => $o->id, 'planned_date' => $o->shipment_date->toDateString(), 'mode' => 'sea', 'quantity' => $o->quantity, 'status' => 'planned']);
        }

        // manual vouchers
        $h = fn ($code) => AccountHead::withoutGlobalScopes()->where('company_id', $cid)->where('code', $code)->value('id');
        $start = now()->subMonthNoOverflow()->startOfMonth();
        AccountingService::post($cid, 'receipt', $start, 'Capital brought in by the owners', [['account' => 'bank', 'dr' => 25000000], ['account' => $h('3000'), 'cr' => 25000000]], null, null, null, 1);
        AccountingService::post($cid, 'contra', $start->copy()->addDays(2), 'Cash withdrawn from bank for petty expenses', [['account' => 'cash', 'dr' => 300000], ['account' => 'bank', 'cr' => 300000]], null, null, null, 1);
        AccountingService::post($cid, 'payment', $start->copy()->addDays(14), 'Electricity bill (DESCO / PBS)', [['account' => $h('5200'), 'dr' => 386500], ['account' => 'bank', 'cr' => 386500]], null, null, null, 1);
        AccountingService::post($cid, 'payment', today()->subDays(5), 'Part payment to fabric and trims suppliers', [['account' => 'payable', 'dr' => 3500000], ['account' => 'bank', 'cr' => 3500000]], null, null, null, 1);
        if (isset($ci)) {
            AccountingService::post($cid, 'payment', $ci->date, 'C&F and freight forwarding charges for '.$ci->invoice_no, [['account' => $h('5400'), 'dr' => 48500, 'order_id' => $first->id], ['account' => 'cash', 'cr' => 48500]], null, null, $first->id, 1);
        }
    }
}
