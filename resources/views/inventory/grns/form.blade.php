<x-app-layout :title="__('New GRN')">
    <x-page-header :title="__('Receive goods')" icon="download" :subtitle="__('Choose an approved purchase order to load its pending quantities, or enter a direct receipt.')"/>
    <form method="get" class="card p-3 mb-4 flex flex-wrap gap-2 items-end">
        <x-field name="purchase_order_id" label="Purchase order" type="select" :options="$pos->mapWithKeys(fn ($p) => [$p->id => $p->po_no.' — '.$p->supplier?->name])->all()" :value="request('purchase_order_id')" class="min-w-72"/>
        <button class="btn-light"><x-icon name="refresh" class="w-4 h-4"/>{{ __('Load') }}</button>
    </form>
    <form method="post" action="{{ route('grns.store') }}" class="space-y-4">@csrf
        <input type="hidden" name="purchase_order_id" value="{{ old('purchase_order_id', $row->purchase_order_id) }}">
        <div class="card p-4 grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <x-field name="date" label="Date" type="date" :value="$row->date" required/>
            <x-field name="store" label="Store" type="select" :options="collect(\App\Services\InventoryService::STORES)->map(fn ($v) => __($v))->all()" :value="$row->store" :empty="false" required/>
            <x-field name="supplier_id" label="Supplier" type="select" :options="\App\Support\Options::suppliers()" :value="$row->supplier_id"/>
            <x-field name="order_id" label="Order" type="select" :options="\App\Support\Options::orders()" :value="$row->order_id"/>
            <x-field name="challan_no" label="Challan no." :value="$row->challan_no"/>
            <x-field name="notes" label="Notes" :value="$row->notes" class="lg:col-span-3"/>
        </div>
        @include('inventory._lines', ['lines' => $lines, 'cols' => ['qty', 'rate', 'rolls'], 'items' => $items])
        <div class="flex justify-end"><button class="btn-primary"><x-icon name="check" class="w-4 h-4"/>{{ __('Receive and post to stock') }}</button></div>
    </form>
</x-app-layout>
