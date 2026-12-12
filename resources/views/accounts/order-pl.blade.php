<x-app-layout :title="__('Order Profit & Loss')">
    <x-page-header :title="__('Order Profit & Loss')" icon="chart" :subtitle="__('Revenue is the full order value. Material comes from store issues and labour from the workers\' payroll, shared by sewn minutes.')">
        <a href="{{ request()->fullUrlWithQuery(['export' => 'xlsx']) }}" class="btn-light"><x-icon name="download" class="w-4 h-4"/>Excel</a>
        <button onclick="window.print()" class="btn-primary"><x-icon name="printer" class="w-4 h-4"/>{{ __('Print') }}</button>
    </x-page-header>
    <div class="grid sm:grid-cols-4 gap-4 mb-4">
        <x-stat :label="__('Revenue')" :value="money($rows->sum('revenue'), 0)" icon="banknote" tone="blue"/>
        <x-stat :label="__('Material')" :value="money($rows->sum('material'), 0)" icon="box" tone="amber"/>
        <x-stat :label="__('Labour')" :value="money($rows->sum('labour'), 0)" icon="users" tone="amber"/>
        <x-stat :label="__('Profit')" :value="money($rows->sum('profit'), 0)" icon="chart" :tone="$rows->sum('profit') >= 0 ? 'green' : 'red'"/>
    </div>
    <div class="card">
        <x-print-head :title="__('Order Profit & Loss')"/>
        <div class="table-wrap"><table class="tbl tbl-print">
            <thead><tr><th>{{ __('Order') }}</th><th>{{ __('Buyer') }}</th><th class="text-right">{{ __('Qty') }}</th><th class="text-right">{{ __('Revenue') }}</th><th class="text-right">{{ __('Material') }}</th><th class="text-right">{{ __('Labour') }}</th><th class="text-right">{{ __('Other') }}</th><th class="text-right">{{ __('Profit') }}</th><th class="text-right">{{ __('Margin') }}</th><th class="text-right">{{ __('Costing margin') }}</th></tr></thead>
            <tbody>@forelse($rows as $x)<tr>
                <td><a class="text-primary font-medium" href="{{ route('orders.show', $x->order) }}">{{ $x->order->po_no }}</a><div class="text-xs text-muted">{{ $x->order->style?->style_no }} · {{ label($x->order->status) }}</div></td>
                <td>{{ $x->order->buyer?->name }}</td><td class="text-right">{{ n($x->order->quantity) }}</td>
                <td class="text-right">{{ money($x->revenue, 0) }}@if($x->estimated)<div class="text-xs text-muted">{{ __('invoiced') }}: {{ money($x->invoiced, 0) }}</div>@endif</td>
                <td class="text-right">{{ money($x->material, 0) }}</td><td class="text-right">{{ money($x->labour, 0) }}</td><td class="text-right">{{ money($x->other, 0) }}</td>
                <td class="text-right font-semibold {{ $x->profit < 0 ? 'text-red-600' : 'text-green-700' }}">{{ money($x->profit, 0) }}</td>
                <td class="text-right">{{ $x->cost > 0 ? n($x->margin, 1).'%' : '—' }}</td><td class="text-right">{{ $x->costing_margin !== null ? n($x->costing_margin, 1).'%' : '—' }}</td>
            </tr>@empty<tr><td colspan="10" class="text-center text-muted py-8">{{ __('No records found.') }}</td></tr>@endforelse</tbody>
        </table></div>
        <p class="p-3 text-xs text-muted">{{ __('Running orders show cost to date against full order value, so their margin rises as production finishes. Foreign currency is converted at the rates in Settings.') }}</p>
    </div>
</x-app-layout>
