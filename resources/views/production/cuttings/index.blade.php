<x-app-layout :title="__('Cutting & Bundles')">
    <x-page-header :title="__('Cutting & Bundles')" icon="scissors" :subtitle="__('Each lay is split into bundles with a barcode card.')">
        @if(can('production.create'))<a href="{{ route('cuttings.create') }}" class="btn-primary"><x-icon name="plus" class="w-4 h-4"/>{{ __('New lay') }}</a>@endif
    </x-page-header>
    @if(can('production.create'))
    <form method="post" action="{{ route('bundles.scan') }}" class="card p-4 mb-4 grid sm:grid-cols-4 gap-3 items-end">@csrf
        <div class="sm:col-span-2"><label class="label">{{ __('Scan bundle card for sewing input') }}</label><input name="bundle_no" class="input font-mono" placeholder="B1-001" autofocus autocomplete="off">@error('bundle_no')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror</div>
        <x-field name="line_id" label="Line" type="select" :options="\App\Support\Options::lines()" :value="old('line_id')" required/>
        <button class="btn-primary justify-center"><x-icon name="check" class="w-4 h-4"/>{{ __('Send to line') }}</button>
    </form>
    @endif
    <div class="card">
        <form class="p-3 border-b border-line"><select name="order_id" class="input w-auto" onchange="this.form.submit()"><option value="">{{ __('Order') }}: {{ __('All') }}</option>@foreach(\App\Support\Options::orders() as $k => $v)<option value="{{ $k }}" @selected(request('order_id') == $k)>{{ $v }}</option>@endforeach</select></form>
        <div class="table-wrap"><table class="tbl">
            <thead><tr><th>{{ __('No.') }}</th><th>{{ __('Date') }}</th><th>{{ __('Order') }}</th><th>{{ __('Color') }}</th><th class="text-right">{{ __('Lay') }}</th><th class="text-right">{{ __('Plies') }}</th><th>{{ __('Ratio') }}</th><th class="text-right">{{ __('Pcs') }}</th><th class="text-right">{{ __('Bundles') }}</th></tr></thead>
            <tbody>@forelse($rows as $c)<tr>
                <td><a class="text-primary font-medium" href="{{ route('cuttings.show', $c) }}">{{ $c->cutting_no }}</a></td><td>{{ fdate($c->date) }}</td><td>{{ $c->order?->po_no }}<div class="text-xs text-muted">{{ $c->order?->style?->style_no }}</div></td>
                <td>{{ $c->color }}</td><td class="text-right">{{ n($c->lay_no) }}</td><td class="text-right">{{ n($c->plies) }}</td><td class="text-sm">{{ collect($c->ratio)->map(fn ($r, $s) => $s.':'.$r)->join(' ') }}</td>
                <td class="text-right font-medium">{{ n($c->total_qty) }}</td><td class="text-right">{{ n($c->bundles_count) }}</td>
            </tr>@empty<tr><td colspan="9" class="text-center text-muted py-8">{{ __('No records found.') }}</td></tr>@endforelse</tbody>
        </table></div><div class="p-3">{{ $rows->links() }}</div>
    </div>
</x-app-layout>
