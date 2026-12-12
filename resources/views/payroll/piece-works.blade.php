<x-app-layout :title="__('Piece Rate Work')">
    <x-page-header :title="__('Piece Rate Work')" icon="scissors" :subtitle="__('Pieces × operation rate. In payroll, piece earning below the minimum wage for the days worked is topped up automatically.')">
        <a href="{{ request()->fullUrlWithQuery(['export' => 'xlsx']) }}" class="btn-light"><x-icon name="download" class="w-4 h-4"/>Excel</a>
    </x-page-header>
    <div class="grid lg:grid-cols-3 gap-4 mb-4">
        <div class="card card-pad lg:col-span-2">
            <form class="flex flex-wrap gap-2 items-end mb-3">
                <x-field name="line_id" type="select" label="Line" :options="\App\Support\Options::lines()" :value="request('line_id')"/>
                <input type="hidden" name="from" value="{{ $from->toDateString() }}"><input type="hidden" name="to" value="{{ $to->toDateString() }}">
                <button class="btn-light">{{ __('Load piece-rate workers') }}</button>
            </form>
            @if($workers->count() && can('payroll.create'))
            <form method="post" action="{{ route('piece-works.store') }}" x-data="{ op: '' }">@csrf
                <div class="grid md:grid-cols-3 gap-2 mb-2">
                    <x-field name="date" type="date" label="Date" :value="today()" required/>
                    <x-field name="order_id" type="select" label="Order" :options="\App\Support\Options::orders(true)"/>
                    <div><label class="label">{{ __('Same operation for all') }}</label><select class="input" x-model="op" @change="document.querySelectorAll('.pw-op').forEach(s => s.value = op)"><option value="">—</option>@foreach($operations as $o)<option value="{{ $o->id }}">{{ $o->name }} ({{ n($o->rate, 2) }})</option>@endforeach</select></div>
                </div>
                <div class="table-wrap"><table class="tbl text-sm"><thead><tr><th>{{ __('ID') }}</th><th>{{ __('Name') }}</th><th>{{ __('Operation') }}</th><th>{{ __('Qty') }}</th></tr></thead><tbody>
                @foreach($workers as $k => $w)
                    <tr><td>{{ bn_digits($w->employee_code) }}<input type="hidden" name="rows[{{ $k }}][employee_id]" value="{{ $w->id }}"></td><td>{{ $w->label }}</td>
                        <td><select name="rows[{{ $k }}][operation_id]" class="input pw-op py-1"><option value="">—</option>@foreach($operations as $o)<option value="{{ $o->id }}">{{ $o->name }} ({{ n($o->rate, 2) }})</option>@endforeach</select></td>
                        <td><input type="number" min="0" name="rows[{{ $k }}][qty]" class="input py-1 w-28"></td></tr>
                @endforeach
                </tbody></table></div>
                <button class="btn-primary mt-3">{{ __('Save entries') }}</button>
            </form>
            @elseif(request('line_id'))<div class="text-sm text-muted">{{ __('No piece-rate workers on this line.') }}</div>@endif
        </div>
        @if(can('payroll.create'))
        <form method="post" action="{{ route('piece-works.import') }}" enctype="multipart/form-data" class="card card-pad space-y-3">@csrf
            <div class="font-semibold">{{ __('Import from Excel') }}</div>
            <p class="text-xs text-muted">{{ __('Columns: employee_code, date, operation (name or id), qty') }}</p>
            <input type="file" name="file" accept=".xlsx,.csv" class="input" required>
            <div class="flex gap-2"><button class="btn-primary">{{ __('Import') }}</button><a href="{{ route('piece-works.template') }}" class="btn-light">{{ __('Template') }}</a></div>
        </form>
        @endif
    </div>
    <div class="card">
        <form class="p-3 flex flex-wrap gap-2 border-b border-line">
            <input type="date" name="from" value="{{ $from->toDateString() }}" class="input w-auto"><input type="date" name="to" value="{{ $to->toDateString() }}" class="input w-auto">
            <select name="line_id" class="input w-auto"><option value="">{{ __('Line') }}: {{ __('All') }}</option>@foreach(\App\Support\Options::lines() as $k => $v)<option value="{{ $k }}" @selected(request('line_id') == $k)>{{ $v }}</option>@endforeach</select>
            <button class="btn-light">{{ __('Show') }}</button>
            <div class="flex-1"></div><div class="text-sm self-center">{{ __('Total') }}: {{ n($sum->q ?? 0) }} {{ __('pcs') }} · {{ money($sum->a ?? 0) }}</div>
        </form>
        <div class="table-wrap"><table class="tbl">
            <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Name') }}</th><th>{{ __('Line') }}</th><th>{{ __('Order') }}</th><th>{{ __('Operation') }}</th><th class="text-right">{{ __('Qty') }}</th><th class="text-right">{{ __('Rate') }}</th><th class="text-right">{{ __('Amount') }}</th><th></th></tr></thead>
            <tbody>@forelse($rows as $p)
                <tr><td>{{ fdate($p->date) }}</td><td>{{ $p->employee?->label }}</td><td>{{ $p->employee?->line?->name }}</td><td>{{ $p->order?->order_no }}</td><td>{{ $p->operation?->name }}</td><td class="text-right">{{ n($p->qty) }}</td><td class="text-right">{{ n($p->rate, 2) }}</td><td class="text-right">{{ money($p->amount) }}</td>
                    <td class="text-right">@if(can('payroll.delete'))<form method="post" action="{{ route('piece-works.destroy', $p) }}" onsubmit="return confirm('{{ __('Delete this record?') }}')">@csrf @method('delete')<button class="btn-light btn-sm text-red-600"><x-icon name="trash" class="w-3.5 h-3.5"/></button></form>@endif</td></tr>
            @empty<tr><td colspan="9" class="text-center text-muted py-8">{{ __('No records found.') }}</td></tr>@endforelse</tbody>
        </table></div><div class="p-3">{{ $rows->links() }}</div>
    </div>
</x-app-layout>
