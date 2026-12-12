@include('pdf._style')
@include('pdf._export-head')
<h2>COMMERCIAL INVOICE</h2>
<table class="t" style="margin-bottom:10px">
    <tr><td width="50%"><b>Invoice No.</b> {{ $ci->invoice_no }}<br><b>Date</b> {{ fdate($ci->date) }}<br><b>EXP No.</b> {{ $ci->exp_no ?: '—' }}</td>
        <td><b>Consignee / Buyer</b><br>{{ $ci->buyer?->name }}<br>{{ $ci->buyer?->country }}</td></tr>
    <tr><td><b>Export LC</b> {{ $ci->exportLc?->lc_no ?? '—' }} @if($ci->exportLc) dated {{ fdate($ci->exportLc->issue_date) }}<br><b>Issuing bank</b> {{ $ci->exportLc->bank }}@endif</td>
        <td><b>Vessel / Flight</b> {{ $ci->vessel ?: '—' }}<br><b>Port of loading</b> {{ $ci->port_of_loading }} · <b>Destination</b> {{ $ci->destination }}</td></tr>
</table>
<table class="t">
    <thead><tr><th>Marks &amp; numbers</th><th>Description of goods</th><th class="r">Quantity (pcs)</th><th class="r">Unit price ({{ $ci->currency }})</th><th class="r">Amount ({{ $ci->currency }})</th></tr></thead>
    <tbody><tr><td>PO {{ $ci->order?->po_no }}<br>Style {{ $ci->order?->style?->style_no }}<br>Ctn 1–{{ $ci->cartons }}</td>
        <td>{{ $ci->order?->style?->description ?: 'Readymade garments' }}<br><span class="m">{{ $ci->order?->style?->fabric_details }}</span></td>
        <td class="r">{{ number_format($ci->quantity) }}</td><td class="r">{{ number_format((float) $ci->unit_price, 4) }}</td><td class="r">{{ number_format((float) $ci->amount, 2) }}</td></tr></tbody>
    <tfoot><tr><td colspan="4" class="r b">Total {{ $ci->currency }}</td><td class="r b">{{ number_format((float) $ci->amount, 2) }}</td></tr></tfoot>
</table>
<p><b>In words:</b> {{ amount_in_words((float) $ci->amount, $ci->currency) }}</p>
<table class="t" style="width:60%"><tr><td>Total cartons</td><td class="r">{{ number_format($ci->cartons) }}</td></tr><tr><td>Net weight</td><td class="r">{{ number_format((float) $ci->net_weight, 2) }} kg</td></tr><tr><td>Gross weight</td><td class="r">{{ number_format((float) $ci->gross_weight, 2) }} kg</td></tr></table>
<p class="m">We certify that the goods are of Bangladesh origin and that this invoice shows their actual price.</p>
<table class="sig"><tr><td></td><td></td><td><span>Authorised signature</span></td></tr></table>
