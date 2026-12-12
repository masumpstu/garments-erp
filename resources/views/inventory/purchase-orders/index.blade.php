<x-app-layout :title="__('Purchase Orders')">
    <x-page-header :title="__('Purchase Orders')" icon="file" :subtitle="__('Draft → Approved → Partly received → Received')">
        @if(can('procurement.create'))<a href="{{ route('purchase-orders.create') }}" class="btn-primary"><x-icon name="plus" class="w-4 h-4"/>{{ __('New purchase order') }}</a>@endif
    </x-page-header>
    <div class="card">
        <form class="p-3 border-b border-line flex flex-wrap gap-2">
            <select name="status" class="input w-auto" onchange="this.form.submit()"><option value="">{{ __('Status') }}: {{ __('All') }}</option>@foreach(['draft', 'approved', 'partial', 'received', 'cancelled'] as $s)<option value="{{ $s }}" @selected(request('status') == $s)>{{ label($s) }}</option>@endforeach</select>
            <select name="supplier_id" class="input w-auto" onchange="this.form.submit()"><option value="">{{ __('Supplier') }}: {{ __('All') }}</option>@foreach(\App\Support\Options::suppliers() as $k => $v)<option value="{{ $k }}" @selected(request('supplier_id') == $k)>{{ $v }}</option>@endforeach</select>
        </form>
        <div class="table-wrap"><table class="tbl">
            <thead><tr><th>{{ __('No.') }}</th><th>{{ __('Date') }}</th><th>{{ __('Supplier') }}</th><th>{{ __('Order') }}</th><th>{{ __('Delivery') }}</th><th class="text-right">{{ __('Total') }}</th><th>{{ __('Status') }}</th></tr></thead>
            <tbody>@forelse($rows as $r)<tr>
                <td><a class="text-primary font-medium" href="{{ route('purchase-orders.show', $r) }}">{{ $r->po_no }}</a></td><td>{{ fdate($r->date) }}</td>
                <td>{{ $r->supplier?->name }}</td><td>{{ $r->order?->po_no ?? '—' }}</td>
                <td class="{{ $r->delivery_date && $r->delivery_date->isPast() && in_array($r->status, ['approved', 'partial']) ? 'text-red-600' : '' }}">{{ fdate($r->delivery_date) }}</td>
                <td class="text-right">{{ $r->currency }} {{ money($r->total) }}</td><td><x-status :value="$r->status"/></td>
            </tr>@empty<tr><td colspan="7" class="text-center text-muted py-8">{{ __('No records found.') }}</td></tr>@endforelse</tbody>
        </table></div><div class="p-3">{{ $rows->links() }}</div>
    </div>
</x-app-layout>
