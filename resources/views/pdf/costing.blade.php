@include('pdf._style')
@include('pdf._letterhead')
<h2>Pre-costing sheet</h2>
<table class="t" style="margin-bottom:8px"><tr><td><b>PO:</b> {{ $order->po_no }}</td><td><b>Style:</b> {{ $order->style?->label }}</td><td><b>Buyer:</b> {{ $order->style?->buyer?->name }}</td></tr>
<tr><td><b>Qty:</b> {{ number_format($order->quantity) }} pcs</td><td><b>FOB:</b> {{ $order->currency }} {{ number_format($order->fob, 4) }} / pc</td><td><b>Shipment:</b> {{ $order->shipment_date->format('d M Y') }}</td></tr></table>
@foreach(['fabrics' => 'Fabric', 'trims' => 'Trims & accessories'] as $g => $title)
<table class="t" style="margin-bottom:8px"><thead><tr><th colspan="6" style="text-align:left">{{ $title }} (per dozen)</th></tr><tr><th>Description</th><th>Unit</th><th>Cons./dz</th><th>Wastage %</th><th>Rate</th><th>Cost/dz</th></tr></thead>
<tbody>@foreach($c->$g ?? [] as $l)<tr><td>{{ $l['description'] }}</td><td>{{ $l['uom'] }}</td><td class="r">{{ $l['consumption'] }}</td><td class="r">{{ $l['wastage'] }}</td><td class="r">{{ $l['rate'] }}</td><td class="r">{{ number_format(\App\Services\MerchandisingService::lineCost($l), 3) }}</td></tr>@endforeach</tbody>
<tfoot><tr><td colspan="5" class="b">Total</td><td class="r b">{{ number_format($t[$g === 'fabrics' ? 'fabric' : 'trims'], 3) }}</td></tr></tfoot></table>
@endforeach
<table class="t" style="width:60%">
<tr><td>CM</td><td class="r">{{ number_format($c->cm_per_dozen, 2) }}</td></tr>
<tr><td>Wash / Print / Embroidery / Others</td><td class="r">{{ number_format($c->wash_per_dozen + $c->print_per_dozen + $c->embroidery_per_dozen + $c->others_per_dozen, 2) }}</td></tr>
<tr><td>Commercial ({{ $c->commercial_pct + 0 }}%) + Commission ({{ $c->commission_pct + 0 }}%)</td><td class="r">{{ number_format($t['commercial'] + $t['commission'], 2) }}</td></tr>
<tr><td class="b">Total cost / dozen</td><td class="r b">{{ number_format($t['total_cost_per_dozen'], 2) }}</td></tr>
<tr><td>FOB / dozen</td><td class="r">{{ number_format($t['fob_per_dozen'], 2) }}</td></tr>
<tr><td class="b">Margin / dozen</td><td class="r b">{{ number_format($t['profit_per_dozen'], 2) }} ({{ $t['profit_pct'] }}%)</td></tr>
<tr><td class="b">Order margin</td><td class="r b">{{ $order->currency }} {{ number_format($t['order_profit'], 2) }}</td></tr>
</table>
<table class="sig"><tr><td><span>Merchandiser</span></td><td><span>Manager</span></td><td><span>Approved by</span></td></tr></table>
