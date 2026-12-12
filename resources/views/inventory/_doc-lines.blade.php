{{-- Read-only lines table. $lines with item; $rate bool; $extra callable-free columns handled by caller --}}
<div class="card"><div class="table-wrap"><table class="tbl">
    <thead><tr><th>#</th><th>{{ __('Item') }}</th><th class="text-right">{{ __('Qty') }}</th><th>{{ __('Unit') }}</th>
        @if($rate ?? false)<th class="text-right">{{ __('Rate') }}</th><th class="text-right">{{ __('Amount') }}</th>@endif
        @if($received ?? false)<th class="text-right">{{ __('Received') }}</th><th class="text-right">{{ __('Balance') }}</th>@endif
        @if($remarks ?? false)<th>{{ __('Remarks') }}</th>@endif</tr></thead>
    <tbody>@foreach($lines as $i => $l)<tr>
        <td class="text-muted">{{ n($i + 1) }}</td><td>{{ $l->item?->name }} <span class="text-xs text-muted">{{ $l->item?->code }}</span></td>
        <td class="text-right">{{ n($l->qty, 2) }}</td><td class="text-muted text-xs">{{ $l->item?->uom }}</td>
        @if($rate ?? false)<td class="text-right">{{ n($l->rate, 2) }}</td><td class="text-right">{{ money($l->qty * $l->rate) }}</td>@endif
        @if($received ?? false)<td class="text-right">{{ n($l->received_qty, 2) }}</td><td class="text-right {{ $l->qty - $l->received_qty > 0 ? 'text-amber-600' : 'text-green-700' }}">{{ n(max(0, $l->qty - $l->received_qty), 2) }}</td>@endif
        @if($remarks ?? false)<td class="text-sm text-muted">{{ $l->remarks }}</td>@endif
    </tr>@endforeach</tbody>
    @if($rate ?? false)<tfoot><tr class="font-semibold"><td colspan="5" class="text-right">{{ __('Total') }}</td><td class="text-right">{{ money($lines->sum(fn ($l) => $l->qty * $l->rate)) }}</td>@if($received ?? false)<td colspan="2"></td>@endif</tr></tfoot>@endif
</table></div></div>
