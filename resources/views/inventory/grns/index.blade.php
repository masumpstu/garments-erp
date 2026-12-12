<x-app-layout :title="__('Goods Receive (GRN)')">
    <x-page-header :title="__('Goods Receive (GRN)')" icon="download" :subtitle="__('Each GRN adds stock to its store at once.')">
        @if(can('inventory.create'))<a href="{{ route('grns.create') }}" class="btn-primary"><x-icon name="plus" class="w-4 h-4"/>{{ __('New GRN') }}</a>@endif
    </x-page-header>
    <div class="card">
        <form class="p-3 border-b border-line"><select name="store" class="input w-auto" onchange="this.form.submit()"><option value="">{{ __('Store') }}: {{ __('All') }}</option>@foreach(\App\Services\InventoryService::STORES as $k => $v)<option value="{{ $k }}" @selected(request('store') == $k)>{{ __($v) }}</option>@endforeach</select></form>
        <div class="table-wrap"><table class="tbl">
            <thead><tr><th>{{ __('No.') }}</th><th>{{ __('Date') }}</th><th>{{ __('Store') }}</th><th>{{ __('Supplier') }}</th><th>{{ __('Purchase order') }}</th><th>{{ __('Order') }}</th><th>{{ __('Challan') }}</th><th class="text-right">{{ __('Value') }}</th></tr></thead>
            <tbody>@forelse($rows as $r)<tr>
                <td><a class="text-primary font-medium" href="{{ route('grns.show', $r) }}">{{ $r->grn_no }}</a></td><td>{{ fdate($r->date) }}</td><td>{{ __(\App\Services\InventoryService::STORES[$r->store] ?? $r->store) }}</td>
                <td>{{ $r->supplier?->name ?? '—' }}</td><td>{{ $r->purchaseOrder?->po_no ?? '—' }}</td><td>{{ $r->order?->po_no ?? '—' }}</td><td>{{ $r->challan_no }}</td><td class="text-right">{{ money($r->total) }}</td>
            </tr>@empty<tr><td colspan="8" class="text-center text-muted py-8">{{ __('No records found.') }}</td></tr>@endforelse</tbody>
        </table></div><div class="p-3">{{ $rows->links() }}</div>
    </div>
</x-app-layout>
