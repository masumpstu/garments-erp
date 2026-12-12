<x-app-layout :title="__('New purchase order')">
    <x-page-header :title="__('New purchase order')" icon="file"/>
    <form method="post" action="{{ route('purchase-orders.store') }}" class="space-y-4">@csrf
        <input type="hidden" name="requisition_id" value="{{ old('requisition_id', $row->requisition_id) }}">
        <div class="card p-4 grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <x-field name="supplier_id" label="Supplier" type="select" :options="\App\Support\Options::suppliers()" :value="$row->supplier_id" required searchable/>
            <x-field name="date" label="Date" type="date" :value="$row->date" required/>
            <x-field name="delivery_date" label="Delivery date" type="date" :value="$row->delivery_date"/>
            <x-field name="currency" label="Currency" type="select" :options="['BDT' => 'BDT', 'USD' => 'USD', 'EUR' => 'EUR']" :value="$row->currency" :empty="false"/>
            <x-field name="order_id" label="Order" type="select" :options="\App\Support\Options::orders(true)" :value="$row->order_id"/>
            <x-field name="btb_lc_id" label="Back-to-back LC" type="select" :options="\App\Models\BtbLc::pluck('lc_no', 'id')->all()" :value="$row->btb_lc_id"/>
            <x-field name="notes" label="Notes" :value="$row->notes" class="lg:col-span-2"/>
        </div>
        @if($row->requisition_id)<p class="text-sm text-muted">{{ __('Lines copied from requisition :no.', ['no' => \App\Models\Requisition::find($row->requisition_id)?->req_no]) }}</p>@endif
        @include('inventory._lines', ['lines' => $lines, 'cols' => ['qty', 'rate', 'rate_required'], 'items' => $items])
        <div class="flex justify-end"><button class="btn-primary"><x-icon name="check" class="w-4 h-4"/>{{ __('Save as draft') }}</button></div>
    </form>
</x-app-layout>
