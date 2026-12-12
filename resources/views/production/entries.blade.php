<x-app-layout :title="__('Finishing & Packing')">
    <x-page-header :title="__('Finishing & Packing')" icon="box" :subtitle="__('Sewing input, finishing, ironing and packing quantities by day.')">
        <a href="{{ request()->fullUrlWithQuery(['export' => 'xlsx']) }}" class="btn-light"><x-icon name="download" class="w-4 h-4"/>Excel</a>
    </x-page-header>
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-4">@foreach(\App\Services\ProductionService::STAGES as $k => $v)<x-stat :label="__($v)" :value="n($totals[$k] ?? 0)" icon="layers"/>@endforeach</div>
    @if(can('production.create'))
    <form method="post" action="{{ route('production.entries.store') }}" class="card p-4 mb-4 grid sm:grid-cols-3 lg:grid-cols-7 gap-3 items-end">@csrf
        <x-field name="date" label="Date" type="date" :value="today()" required/>
        <x-field name="stage" label="Stage" type="select" :options="collect(\App\Services\ProductionService::STAGES)->map(fn ($v) => __($v))->all()" :empty="false" required/>
        <x-field name="order_id" label="Order" type="select" :options="\App\Support\Options::orders(true)" required class="lg:col-span-2"/>
        <x-field name="line_id" label="Line" type="select" :options="\App\Support\Options::lines()"/>
        <x-field name="qty" label="Qty" type="number" required/>
        <button class="btn-primary justify-center"><x-icon name="plus" class="w-4 h-4"/>{{ __('Add') }}</button>
    </form>
    @endif
    <div class="card">
        <form class="p-3 border-b border-line flex flex-wrap gap-2">
            <select name="stage" class="input w-auto" onchange="this.form.submit()"><option value="">{{ __('Stage') }}: {{ __('All') }}</option>@foreach(\App\Services\ProductionService::STAGES as $k => $v)<option value="{{ $k }}" @selected(request('stage') == $k)>{{ __($v) }}</option>@endforeach</select>
            <select name="order_id" class="input w-auto" onchange="this.form.submit()"><option value="">{{ __('Order') }}: {{ __('All') }}</option>@foreach(\App\Support\Options::orders() as $k => $v)<option value="{{ $k }}" @selected(request('order_id') == $k)>{{ $v }}</option>@endforeach</select>
            <input type="date" name="from" value="{{ request('from') }}" class="input w-auto"><input type="date" name="to" value="{{ request('to') }}" class="input w-auto"><button class="btn-light"><x-icon name="filter" class="w-4 h-4"/></button>
        </form>
        <div class="table-wrap"><table class="tbl">
            <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Stage') }}</th><th>{{ __('Order') }}</th><th>{{ __('Line') }}</th><th class="text-right">{{ __('Qty') }}</th><th>{{ __('Note') }}</th><th></th></tr></thead>
            <tbody>@forelse($rows as $e)<tr>
                <td>{{ fdate($e->date) }}</td><td>{{ __(\App\Services\ProductionService::STAGES[$e->stage] ?? $e->stage) }}</td><td>{{ $e->order?->po_no }}</td><td>{{ $e->line?->name ?? '—' }}</td><td class="text-right">{{ n($e->qty) }}</td><td class="text-sm text-muted">{{ $e->note }}</td>
                <td>@if(can('production.delete'))<form method="post" action="{{ route('production.entries.destroy', $e) }}" onsubmit="return confirm('{{ __('Delete?') }}')">@csrf @method('delete')<button class="text-red-600"><x-icon name="trash" class="w-4 h-4"/></button></form>@endif</td>
            </tr>@empty<tr><td colspan="7" class="text-center text-muted py-8">{{ __('No records found.') }}</td></tr>@endforelse</tbody>
        </table></div><div class="p-3">{{ $rows->links() }}</div>
    </div>
</x-app-layout>
