@include('pdf._style')
@include('pdf._letterhead')
<h2>{{ __('Purchase Order') }}</h2>
<table class="t" style="margin-bottom:10px">
    <tr><td><b>{{ __('PO no.') }}</b> {{ $po->po_no }}</td><td><b>{{ __('Date') }}</b> {{ fdate($po->date) }}</td><td><b>{{ __('Delivery') }}</b> {{ fdate($po->delivery_date) }}</td></tr>
    <tr><td colspan="2"><b>{{ __('Supplier') }}</b> {{ $po->supplier?->name }}<br>{{ $po->supplier?->address }} {{ $po->supplier?->phone }}</td><td><b>{{ __('Order') }}</b> {{ $po->order?->po_no ?? '—' }}<br><b>{{ __('Status') }}</b> {{ label($po->status) }}</td></tr>
</table>
<table class="t">
    <thead><tr><th>#</th><th>{{ __('Item') }}</th><th>{{ __('Unit') }}</th><th class="r">{{ __('Qty') }}</th><th class="r">{{ __('Rate') }} ({{ $po->currency }})</th><th class="r">{{ __('Amount') }}</th></tr></thead>
    <tbody>@foreach($po->lines as $i => $l)<tr><td>{{ n($i + 1) }}</td><td>{{ $l->item?->name }}</td><td>{{ $l->item?->uom }}</td><td class="r">{{ n($l->qty, 2) }}</td><td class="r">{{ n($l->rate, 2) }}</td><td class="r">{{ money($l->amount) }}</td></tr>@endforeach</tbody>
    <tfoot><tr><td colspan="5" class="r b">{{ __('Total') }}</td><td class="r b">{{ $po->currency }} {{ money($po->total) }}</td></tr></tfoot>
</table>
@if($po->notes)<p>{{ $po->notes }}</p>@endif
<table class="sig"><tr><td>{{ __('Prepared by') }}</td><td>{{ __('Checked by') }}</td><td>{{ __('Approved by') }}</td></tr></table>
