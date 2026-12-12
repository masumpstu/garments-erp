@include('pdf._style')
@include('pdf._export-head')
<h2>PROFORMA INVOICE</h2>
<table class="t" style="margin-bottom:10px">
    <tr><td width="50%"><b>PI No.</b> {{ $pi->pi_no }}<br><b>Date</b> {{ fdate($pi->date) }}</td>
        <td><b>Buyer</b><br>{{ $pi->buyer?->name }}<br>{{ $pi->buyer?->country }}</td></tr>
    <tr><td><b>Order / PO</b> {{ $pi->order?->po_no }}<br><b>Style</b> {{ $pi->order?->style?->style_no }} {{ $pi->order?->style?->description }}</td>
        <td><b>Export LC</b> {{ $pi->exportLc?->lc_no ?? 'To be opened' }}<br><b>Shipment</b> {{ fdate($pi->order?->shipment_date) }}</td></tr>
</table>
<table class="t">
    <thead><tr><th>Description of goods</th><th class="r">Quantity (pcs)</th><th class="r">Unit price ({{ $pi->currency }})</th><th class="r">Amount ({{ $pi->currency }})</th></tr></thead>
    <tbody><tr><td>{{ $pi->order?->style?->description ?: 'Readymade garments' }} — Style {{ $pi->order?->style?->style_no }}<br><span class="m">{{ $pi->order?->breakdowns?->groupBy('color')->map(fn ($g, $c) => $c.': '.number_format($g->sum('quantity')))->implode(', ') }}</span></td>
        <td class="r">{{ number_format($pi->quantity) }}</td><td class="r">{{ number_format((float) $pi->unit_price, 4) }}</td><td class="r">{{ number_format((float) $pi->amount, 2) }}</td></tr></tbody>
    <tfoot><tr><td colspan="3" class="r b">Total {{ $pi->currency }}</td><td class="r b">{{ number_format((float) $pi->amount, 2) }}</td></tr></tfoot>
</table>
<p><b>In words:</b> {{ amount_in_words((float) $pi->amount, $pi->currency) }}</p>
@if($pi->terms)<p><b>Terms and conditions</b><br>{!! nl2br(e($pi->terms)) !!}</p>@endif
<table class="sig"><tr><td></td><td></td><td><span>Authorised signature</span></td></tr></table>
