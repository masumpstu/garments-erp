<x-app-layout :title="$row->grn_no">
    <x-page-header :title="__('GRN').' '.$row->grn_no" icon="download" :subtitle="fdate($row->date).' · '.__(\App\Services\InventoryService::STORES[$row->store] ?? $row->store)">
        <button onclick="window.print()" class="btn-light"><x-icon name="printer" class="w-4 h-4"/>{{ __('Print') }}</button>
    </x-page-header>
    <x-print-head :title="__('Goods Received Note').' '.$row->grn_no"/>
    <div class="card p-4 mb-4 grid sm:grid-cols-4 gap-3 text-sm">
        <div><div class="text-muted">{{ __('Supplier') }}</div>{{ $row->supplier?->name ?? '—' }}</div>
        <div><div class="text-muted">{{ __('Purchase order') }}</div>@if($row->purchaseOrder)<a class="text-primary" href="{{ route('purchase-orders.show', $row->purchaseOrder) }}">{{ $row->purchaseOrder->po_no }}</a>@else — @endif</div>
        <div><div class="text-muted">{{ __('Order') }}</div>{{ $row->order?->po_no ?? '—' }}</div>
        <div><div class="text-muted">{{ __('Challan') }}</div>{{ $row->challan_no ?: '—' }}</div>
    </div>
    @include('inventory._doc-lines', ['lines' => $row->lines, 'rate' => true])
</x-app-layout>
