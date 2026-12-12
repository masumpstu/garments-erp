@php $titles = ['issue' => 'Issue to production', 'return' => 'Return to store', 'transfer' => 'Transfer between stores']; @endphp
<x-app-layout :title="__($titles[$row->type] ?? 'Issue')">
    <x-page-header :title="__($titles[$row->type] ?? 'Issue')" icon="upload" :subtitle="$row->type === 'return' ? null : __('You cannot issue more than the store holds.')"/>
    <form method="post" action="{{ route('stock-issues.store') }}" class="space-y-4">@csrf
        <input type="hidden" name="type" value="{{ $row->type }}">
        <div class="card p-4 grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <x-field name="date" label="Date" type="date" :value="$row->date" required/>
            <x-field name="store" :label="$row->type === 'transfer' ? 'From store' : 'Store'" type="select" :options="collect(\App\Services\InventoryService::STORES)->map(fn ($v) => __($v))->all()" :value="$row->store" :empty="false" required/>
            @if($row->type === 'transfer')
                <x-field name="to_store" label="To store" type="select" :options="collect(\App\Services\InventoryService::STORES)->map(fn ($v) => __($v))->all()" :value="'trims'" required/>
            @else
                <x-field name="department" :label="$row->type === 'return' ? 'Returned by' : 'Issued to'" type="select" :options="collect(\App\Http\Controllers\Inventory\StockIssueController::DEPARTMENTS)->map(fn ($v) => __($v))->all()" :value="$row->department"/>
            @endif
            <x-field name="order_id" label="Order" type="select" :options="\App\Support\Options::orders(true)" :value="$row->order_id"/>
            <x-field name="notes" label="Notes" :value="$row->notes" class="lg:col-span-4"/>
        </div>
        @include('inventory._lines', ['lines' => [['item_id' => '', 'qty' => '']], 'cols' => ['qty'], 'items' => $items])
        <div class="flex justify-end"><button class="btn-primary"><x-icon name="check" class="w-4 h-4"/>{{ __('Post') }}</button></div>
    </form>
</x-app-layout>
