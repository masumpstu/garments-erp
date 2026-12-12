<x-app-layout :title="__('Issue / Return / Transfer')">
    <x-page-header :title="__('Issue / Return / Transfer')" icon="upload" :subtitle="__('Issues take stock out of a store; returns bring it back; transfers move it between stores.')">
        @if(can('inventory.create'))
            <a href="{{ route('stock-issues.create', ['type' => 'issue']) }}" class="btn-primary"><x-icon name="upload" class="w-4 h-4"/>{{ __('Issue') }}</a>
            <a href="{{ route('stock-issues.create', ['type' => 'return']) }}" class="btn-light"><x-icon name="download" class="w-4 h-4"/>{{ __('Return') }}</a>
            <a href="{{ route('stock-issues.create', ['type' => 'transfer']) }}" class="btn-light"><x-icon name="refresh" class="w-4 h-4"/>{{ __('Transfer') }}</a>
        @endif
    </x-page-header>
    <div class="card">
        <form class="p-3 border-b border-line"><select name="type" class="input w-auto" onchange="this.form.submit()"><option value="">{{ __('Type') }}: {{ __('All') }}</option>@foreach(['issue', 'return', 'transfer'] as $s)<option value="{{ $s }}" @selected(request('type') == $s)>{{ label($s) }}</option>@endforeach</select></form>
        <div class="table-wrap"><table class="tbl">
            <thead><tr><th>{{ __('No.') }}</th><th>{{ __('Date') }}</th><th>{{ __('Type') }}</th><th>{{ __('Store') }}</th><th>{{ __('Department') }}</th><th>{{ __('Order') }}</th><th class="text-right">{{ __('Lines') }}</th></tr></thead>
            <tbody>@forelse($rows as $r)<tr>
                <td><a class="text-primary font-medium" href="{{ route('stock-issues.show', $r) }}">{{ $r->issue_no }}</a></td><td>{{ fdate($r->date) }}</td>
                <td><span class="badge {{ ['issue' => 'badge-amber', 'return' => 'badge-green', 'transfer' => 'badge-gray'][$r->type] ?? 'badge-gray' }}">{{ label($r->type) }}</span></td>
                <td>{{ __(\App\Services\InventoryService::STORES[$r->store] ?? $r->store) }}@if($r->to_store) → {{ __(\App\Services\InventoryService::STORES[$r->to_store] ?? $r->to_store) }}@endif</td>
                <td>{{ $r->department ? label($r->department) : '—' }}</td><td>{{ $r->order?->po_no ?? '—' }}</td><td class="text-right">{{ n($r->lines_count) }}</td>
            </tr>@empty<tr><td colspan="7" class="text-center text-muted py-8">{{ __('No records found.') }}</td></tr>@endforelse</tbody>
        </table></div><div class="p-3">{{ $rows->links() }}</div>
    </div>
</x-app-layout>
