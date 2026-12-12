<?php

namespace App\Http\Controllers\Commercial;

use App\Http\Controllers\Controller;
use App\Models\Carton;
use App\Models\CommercialInvoice;
use App\Models\ExportLc;
use App\Models\ProformaInvoice;
use App\Models\Shipment;
use App\Support\Pdf;

class CommercialController extends Controller
{
    /** LC position and shipment schedule at a glance. */
    public function index()
    {
        $lcs = ExportLc::with('buyer')->orderBy('expiry_date')->get()->map(function ($lc) {
            $lc->invoiced = (float) CommercialInvoice::where('export_lc_id', $lc->id)->sum('amount');
            $lc->balance = round((float) $lc->value - $lc->invoiced, 2);
            $lc->days_left = $lc->expiry_date ? (int) round(now()->startOfDay()->diffInDays($lc->expiry_date, false)) : null;

            return $lc;
        });
        $shipments = Shipment::with('order.buyer', 'commercialInvoice')->orderBy('planned_date')->get();
        $late = $shipments->filter(fn ($s) => ! $s->ex_factory_date && $s->planned_date && $s->planned_date->lt(now()->startOfDay()));

        return view('commercial.index', compact('lcs', 'shipments', 'late'));
    }

    /** Export documents go to foreign buyers and banks, so they are always printed in English. */
    protected function english(): void
    {
        app()->setLocale('en');
        config(['erp.force_en_digits' => true]);
    }

    public function pi(ProformaInvoice $pi)
    {
        $this->english();
        return Pdf::view('pdf.proforma-invoice', ['pi' => $pi->load('buyer', 'order.style', 'order.breakdowns', 'exportLc')], 'PI-'.$pi->pi_no);
    }

    public function invoice(CommercialInvoice $invoice)
    {
        $this->english();
        return Pdf::view('pdf.commercial-invoice', ['ci' => $invoice->load('buyer', 'order.style', 'exportLc')], 'invoice-'.$invoice->invoice_no);
    }

    public function packing(CommercialInvoice $invoice)
    {
        $this->english();
        $invoice->load('buyer', 'order.style', 'exportLc');
        $cartons = Carton::where('order_id', $invoice->order_id)->orderBy('carton_from')->get()->map(function ($c) {
            $c->count = max(0, $c->carton_to - $c->carton_from + 1);
            $c->pcs = $c->count * $c->pcs_per_carton;
            $c->nw = round($c->count * (float) $c->net_weight, 2);
            $c->gw = round($c->count * (float) $c->gross_weight, 2);
            $c->vol = round($c->count * (float) $c->cbm, 3);

            return $c;
        });

        return Pdf::view('pdf.packing-list', ['ci' => $invoice, 'cartons' => $cartons], 'packing-list-'.$invoice->invoice_no);
    }
}
