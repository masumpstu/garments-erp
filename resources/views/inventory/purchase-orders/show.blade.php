<x-app-layout :title="$row->po_no">
    <x-page-header :title="__('Purchase order').' '.$row->po_no" icon="file" :subtitle="$row->supplier?->name.' · '.fdate($row->date)">
        <x-status :value="$row->status"/>
        <a href="{{ route('purchase-orders.pdf', $row) }}" class="btn-light" target="_blank"><x-icon name="printer" class="w-4 h-4"/>PDF</a>
        @if($row->status === 'draft' && can('procurement.approve'))<form method="post" action="{{ route('purchase-orders.approve', $row) }}">@csrf<button class="btn-primary"><x-icon name="check" class="w-4 h-4"/>{{ __('Approve') }}</button></form>@endif
        @if(in_array($row->status, ['approved', 'partial']) && can('inventory.create'))<a href="{{ route('grns.create', ['purchase_order_id' => $row->id]) }}" class="btn-primary"><x-icon name="download" class="w-4 h-4"/>{{ __('Receive goods') }}</a>@endif
        @if(in_array($row->status, ['draft', 'approved']) && can('procurement.approve'))<form method="post" action="{{ route('purchase-orders.cancel', $row) }}" onsubmit="return confirm('{{ __('Cancel this purchase order?') }}')">@csrf<button class="btn-light text-red-600">{{ __('Cancel') }}</button></form>@endif
    </x-page-header>
    <div class="grid sm:grid-cols-4 gap-3 mb-4">
        <x-stat :label="__('Total')" :value="$row->currency.' '.money($row->total)" icon="wallet"/>
        <x-stat :label="__('Delivery')" :value="fdate($row->delivery_date)" icon="truck" :tone="$row->delivery_date && $row->delivery_date->isPast() && in_array($row->status, ['approved', 'partial']) ? 'red' : null"/>
        <x-stat :label="__('Order')" :value="$row->order?->po_no ?? '—'" icon="shirt"/>
        <x-stat :label="__('Back-to-back LC')" :value="$row->btbLc?->lc_no ?? '—'" icon="file" :hint="$row->requisition ? __('From').' '.$row->requisition->req_no : null"/>
    </div>
    @include('inventory._doc-lines', ['lines' => $row->lines, 'rate' => true, 'received' => true])
    @if($grns->count())
        <h3 class="font-semibold mt-6 mb-2">{{ __('Goods received') }}</h3>
        <div class="card"><table class="tbl"><tbody>@foreach($grns as $g)<tr><td><a class="text-primary" href="{{ route('grns.show', $g) }}">{{ $g->grn_no }}</a></td><td>{{ fdate($g->date) }}</td><td>{{ __('Challan') }} {{ $g->challan_no }}</td><td class="text-right">{{ money($g->total) }}</td></tr>@endforeach</tbody></table></div>
    @endif
</x-app-layout>
