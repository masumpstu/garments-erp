<x-app-layout :title="$row->issue_no">
    <x-page-header :title="label($row->type).' '.$row->issue_no" icon="upload" :subtitle="fdate($row->date).' · '.__(\App\Services\InventoryService::STORES[$row->store] ?? $row->store).($row->to_store ? ' → '.__(\App\Services\InventoryService::STORES[$row->to_store] ?? $row->to_store) : '').($row->department ? ' · '.label($row->department) : '')">
        <button onclick="window.print()" class="btn-light"><x-icon name="printer" class="w-4 h-4"/>{{ __('Print') }}</button>
    </x-page-header>
    <x-print-head :title="label($row->type).' '.$row->issue_no"/>
    @if($row->order)<p class="mb-3 text-sm">{{ __('Order') }}: <b>{{ $row->order->po_no }}</b></p>@endif
    @include('inventory._doc-lines', ['lines' => $row->lines])
    <table class="hidden print:table w-full mt-16 text-sm text-center"><tr><td>{{ __('Received by') }}</td><td>{{ __('Store keeper') }}</td><td>{{ __('Approved by') }}</td></tr></table>
</x-app-layout>
