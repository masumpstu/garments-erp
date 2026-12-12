<x-app-layout :title="$row->req_no">
    <x-page-header :title="__('Requisition').' '.$row->req_no" icon="clipboard" :subtitle="fdate($row->date).($row->order ? ' · '.$row->order->po_no : '').($row->department ? ' · '.label($row->department) : '')">
        <x-status :value="$row->status"/>
        @if($row->status === 'pending' && can('procurement.approve'))
            <form method="post" action="{{ route('requisitions.decide', $row) }}">@csrf<input type="hidden" name="status" value="approved"><button class="btn-primary"><x-icon name="check" class="w-4 h-4"/>{{ __('Approve') }}</button></form>
            <form method="post" action="{{ route('requisitions.decide', $row) }}">@csrf<input type="hidden" name="status" value="rejected"><button class="btn-light text-red-600"><x-icon name="x" class="w-4 h-4"/>{{ __('Reject') }}</button></form>
        @endif
        @if($row->status === 'approved' && can('procurement.create'))<a href="{{ route('purchase-orders.create', ['requisition_id' => $row->id]) }}" class="btn-primary"><x-icon name="file" class="w-4 h-4"/>{{ __('Make purchase order') }}</a>@endif
        @if($row->status === 'pending' && can('procurement.delete'))<form method="post" action="{{ route('requisitions.destroy', $row) }}" onsubmit="return confirm('{{ __('Delete?') }}')">@csrf @method('delete')<button class="btn-light"><x-icon name="trash" class="w-4 h-4"/></button></form>@endif
    </x-page-header>
    @if($row->notes)<div class="card p-3 mb-4 text-sm">{{ $row->notes }}</div>@endif
    @include('inventory._doc-lines', ['lines' => $row->lines, 'remarks' => true])
</x-app-layout>
