<x-app-layout :title="__('New requisition')">
    <x-page-header :title="__('New requisition')" icon="clipboard" :subtitle="__('Pick an order to fill the lines from its BOM.')"/>
    <form method="get" class="card p-3 mb-4 flex flex-wrap gap-2 items-end">
        <x-field name="order_id" label="Fill from order BOM" type="select" :options="\App\Support\Options::orders(true)" :value="request('order_id')" class="min-w-64"/>
        <button class="btn-light"><x-icon name="refresh" class="w-4 h-4"/>{{ __('Load') }}</button>
    </form>
    <form method="post" action="{{ route('requisitions.store') }}" class="space-y-4">@csrf
        <div class="card p-4 grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <x-field name="date" label="Date" type="date" :value="$row->date" required/>
            <x-field name="order_id" label="Order" type="select" :options="\App\Support\Options::orders(true)" :value="$row->order_id"/>
            <x-field name="department" label="Department" type="select" :options="collect(\App\Http\Controllers\Inventory\StockIssueController::DEPARTMENTS)->map(fn ($v) => __($v))->all()" :value="$row->department"/>
            <x-field name="notes" label="Notes" :value="$row->notes"/>
        </div>
        @include('inventory._lines', ['lines' => $lines, 'cols' => ['qty', 'remarks'], 'items' => $items])
        <div class="flex justify-end"><button class="btn-primary"><x-icon name="check" class="w-4 h-4"/>{{ __('Save') }}</button></div>
    </form>
</x-app-layout>
