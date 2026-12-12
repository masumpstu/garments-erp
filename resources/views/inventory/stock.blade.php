<x-app-layout :title="__('Stock Report')">
    <x-page-header :title="__('Stock Report')" icon="box" :subtitle="__('Balances come from every GRN, issue, return and transfer.')">
        <a href="{{ request()->fullUrlWithQuery(['export' => 'xlsx']) }}" class="btn-light"><x-icon name="download" class="w-4 h-4"/>Excel</a>
    </x-page-header>
    @if($low->count())
        <div class="card p-4 mb-4 border-l-4 border-red-500">
            <h3 class="font-semibold flex items-center gap-2 mb-2"><x-icon name="alert" class="w-5 h-5 text-red-600"/>{{ __(':n items at or below re-order level', ['n' => n($low->count())]) }}</h3>
            <div class="flex flex-wrap gap-2">@foreach($low as $i)<a href="{{ route('stock.ledger', $i) }}" class="badge badge-red">{{ $i->name }}: {{ n($i->balance, 2) }} / {{ n($i->reorder_level) }} {{ $i->uom }}</a>@endforeach</div>
        </div>
    @endif
    <div class="card mb-4">
        <form class="p-3 border-b border-line flex flex-wrap gap-2">
            <select name="store" class="input w-auto" onchange="this.form.submit()"><option value="">{{ __('Store') }}: {{ __('All') }}</option>@foreach(\App\Services\InventoryService::STORES as $k => $v)<option value="{{ $k }}" @selected(request('store') == $k)>{{ __($v) }}</option>@endforeach</select>
            <select name="order_id" class="input w-auto" onchange="this.form.submit()"><option value="">{{ __('Order') }}: {{ __('All') }}</option>@foreach(\App\Support\Options::orders() as $k => $v)<option value="{{ $k }}" @selected(request('order_id') == $k)>{{ $v }}</option>@endforeach</select>
        </form>
        <div class="table-wrap"><table class="tbl">
            <thead><tr><th>{{ __('Store') }}</th><th>{{ __('Item') }}</th><th class="text-right">{{ __('Balance') }}</th><th>{{ __('Unit') }}</th><th class="text-right">{{ __('Avg rate') }}</th><th class="text-right">{{ __('Value') }}</th><th></th></tr></thead>
            <tbody>@forelse($data as $x)<tr>
                <td>{{ __(\App\Services\InventoryService::STORES[$x->store] ?? $x->store) }}</td><td>{{ $x->item->name }} <span class="text-xs text-muted">{{ $x->item->code }}</span></td>
                <td class="text-right font-medium {{ $x->bal <= 0 ? 'text-red-600' : '' }}">{{ n($x->bal, 2) }}</td><td class="text-xs text-muted">{{ $x->item->uom }}</td>
                <td class="text-right">{{ n($x->avg, 2) }}</td><td class="text-right">{{ money($x->bal * $x->avg) }}</td>
                <td><a class="text-primary text-sm" href="{{ route('stock.ledger', [$x->item, 'store' => $x->store]) }}">{{ __('Ledger') }}</a></td>
            </tr>@empty<tr><td colspan="7" class="text-center text-muted py-8">{{ __('No records found.') }}</td></tr>@endforelse</tbody>
            <tfoot><tr class="font-semibold"><td colspan="5" class="text-right">{{ __('Total value') }}</td><td class="text-right">{{ money($data->sum(fn ($x) => $x->bal * $x->avg)) }}</td><td></td></tr></tfoot>
        </table></div>
    </div>
    @if($byOrder->count())
        <h3 class="font-semibold mb-2">{{ __('Order-wise stock') }}</h3>
        <div class="card"><table class="tbl"><thead><tr><th>{{ __('Order') }}</th><th>{{ __('Style') }}</th><th class="text-right">{{ __('Items') }}</th><th></th></tr></thead><tbody>
            @foreach($byOrder as $b)<tr><td>{{ $orders[$b->order_id]?->po_no ?? '#'.$b->order_id }}</td><td>{{ $orders[$b->order_id]?->style?->style_no }}</td><td class="text-right">{{ n($b->items) }}</td><td><a class="text-primary text-sm" href="{{ route('stock.index', ['order_id' => $b->order_id]) }}">{{ __('View') }}</a></td></tr>@endforeach
        </tbody></table></div>
    @endif
</x-app-layout>
