<x-app-layout :title="__('Stock ledger')">
    <x-page-header :title="__('Stock ledger').': '.$item->name" icon="book" :subtitle="__('Balance').': '.n($moves->first()?->running ?? 0, 2).' '.$item->uom.(request('store') ? ' · '.__(\App\Services\InventoryService::STORES[request('store')] ?? request('store')) : '')">
        <form class="flex gap-2"><select name="store" class="input w-auto" onchange="this.form.submit()"><option value="">{{ __('All stores') }}</option>@foreach(\App\Services\InventoryService::STORES as $k => $v)<option value="{{ $k }}" @selected(request('store') == $k)>{{ __($v) }}</option>@endforeach</select></form>
    </x-page-header>
    <div class="card"><div class="table-wrap"><table class="tbl">
        <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Type') }}</th><th>{{ __('Store') }}</th><th>{{ __('Order') }}</th><th>{{ __('Reference') }}</th><th class="text-right">{{ __('In') }}</th><th class="text-right">{{ __('Out') }}</th><th class="text-right">{{ __('Balance') }}</th></tr></thead>
        <tbody>@forelse($moves as $m)<tr>
            <td>{{ fdate($m->date) }}</td><td>{{ label($m->type) }}</td><td>{{ __(\App\Services\InventoryService::STORES[$m->store] ?? $m->store) }}</td><td>{{ $m->order?->po_no ?? '—' }}</td><td class="text-sm">{{ $m->note }}</td>
            <td class="text-right text-green-700">{{ $m->qty > 0 ? n($m->qty, 2) : '' }}</td><td class="text-right text-red-600">{{ $m->qty < 0 ? n(-$m->qty, 2) : '' }}</td><td class="text-right font-medium">{{ n($m->running, 2) }}</td>
        </tr>@empty<tr><td colspan="8" class="text-center text-muted py-8">{{ __('No records found.') }}</td></tr>@endforelse</tbody>
    </table></div></div>
</x-app-layout>
