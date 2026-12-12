@include('pdf._style')
@include('pdf._export-head')
<h2>PACKING LIST</h2>
<table class="t" style="margin-bottom:10px">
    <tr><td width="50%"><b>Invoice No.</b> {{ $ci->invoice_no }} · <b>Date</b> {{ fdate($ci->date) }}<br><b>PO</b> {{ $ci->order?->po_no }} · <b>Style</b> {{ $ci->order?->style?->style_no }}</td>
        <td><b>Buyer</b> {{ $ci->buyer?->name }}<br><b>Export LC</b> {{ $ci->exportLc?->lc_no ?? '—' }} · <b>Destination</b> {{ $ci->destination }}</td></tr>
</table>
<table class="t">
    <thead><tr><th>Carton no.</th><th class="r">Cartons</th><th>Colour</th><th>Size ratio</th><th class="r">Pcs / ctn</th><th class="r">Total pcs</th><th class="r">N.W. (kg)</th><th class="r">G.W. (kg)</th><th class="r">CBM</th></tr></thead>
    <tbody>@forelse($cartons as $c)<tr><td>{{ $c->carton_from }} – {{ $c->carton_to }}</td><td class="r">{{ $c->count }}</td><td>{{ $c->color }}</td><td>{{ $c->size_ratio }}</td><td class="r">{{ $c->pcs_per_carton }}</td><td class="r">{{ number_format($c->pcs) }}</td><td class="r">{{ number_format($c->nw, 2) }}</td><td class="r">{{ number_format($c->gw, 2) }}</td><td class="r">{{ number_format($c->vol, 3) }}</td></tr>
    @empty<tr><td colspan="9" class="c m">No cartons entered for this order yet.</td></tr>@endforelse</tbody>
    <tfoot><tr class="b"><td>Total</td><td class="r b">{{ $cartons->sum('count') }}</td><td colspan="3"></td><td class="r b">{{ number_format($cartons->sum('pcs')) }}</td><td class="r b">{{ number_format($cartons->sum('nw'), 2) }}</td><td class="r b">{{ number_format($cartons->sum('gw'), 2) }}</td><td class="r b">{{ number_format($cartons->sum('vol'), 3) }}</td></tr></tfoot>
</table>
<p class="m">Net and gross weights and CBM are per carton in the carton entry and are multiplied by the number of cartons here.</p>
<table class="sig"><tr><td></td><td></td><td><span>Authorised signature</span></td></tr></table>
