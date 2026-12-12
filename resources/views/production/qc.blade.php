<x-app-layout :title="__('Inline / End-line QC')">
    <x-page-header :title="__('Inline / End-line QC')" icon="check-circle" :subtitle="__('DHU = defects ÷ pieces checked × 100')"/>
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-4">
        <x-stat :label="__('Checked')" :value="n($checked)" icon="eye" :hint="fdate($from).' – '.fdate($to)"/>
        <x-stat :label="__('DHU')" :value="n($dhu, 2).'%'" icon="alert" :tone="$dhu > 5 ? 'red' : 'green'"/>
        <x-stat :label="__('Worst line')" :value="$byLine->sortByDesc('dhu')->keys()->first() ?? '—'" icon="factory" :hint="$byLine->count() ? n($byLine->max('dhu'), 2).'%' : null"/>
        <x-stat :label="__('Top defect')" :value="$pareto->keys()->first() ?? '—'" icon="target" :hint="$pareto->count() ? n($pareto->first()) : null"/>
    </div>
    @if(can('qc.create'))
    <form method="post" action="{{ route('qc.store') }}" class="card p-4 mb-4" x-data="{ d: {} , get total() { return Object.values(this.d).reduce((a, b) => a + (parseInt(b) || 0), 0) } }">@csrf
        <div class="grid sm:grid-cols-3 lg:grid-cols-8 gap-3 items-end">
            <x-field name="type" label="Type" type="select" :options="['endline' => __('End-line'), 'inline' => __('Inline')]" :empty="false"/>
            <x-field name="date" label="Date" type="date" :value="today()" required/>
            <x-field name="line_id" label="Line" type="select" :options="\App\Support\Options::lines()" required/>
            <x-field name="order_id" label="Order" type="select" :options="\App\Support\Options::orders(true)" required class="lg:col-span-2"/>
            <x-field name="hour" label="Hour" type="number"/>
            <x-field name="checked_qty" label="Checked" type="number" required/>
            <div><label class="label">{{ __('Defects') }}</label><div class="input bg-subtle text-center font-semibold" x-text="window.bnDigits(String(total))"></div></div>
        </div>
        <div class="mt-3 grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-6 gap-2">@foreach($types as $t)
            <label class="flex items-center gap-2 text-sm border border-line rounded-lg px-2 py-1"><span class="flex-1 truncate">{{ localized_name($t) }} @if($t->severity === 'critical')<span class="text-red-600">●</span>@endif</span><input type="number" min="0" name="defects[{{ $t->id }}]" x-model="d[{{ $t->id }}]" class="input w-16 py-1 text-center"></label>
        @endforeach</div>
        <div class="mt-3 flex flex-wrap gap-3 items-end">
            <x-field name="rework_qty" label="Rework" type="number" class="w-28"/>
            <x-field name="reject_qty" label="Reject" type="number" class="w-28"/>
            <button class="btn-primary"><x-icon name="check" class="w-4 h-4"/>{{ __('Save') }}</button>
        </div>
    </form>
    @endif
    <div class="grid lg:grid-cols-2 gap-4 mb-4">
        <div class="card"><div class="p-3 border-b border-line font-semibold">{{ __('DHU by line') }}</div><table class="tbl"><thead><tr><th>{{ __('Line') }}</th><th class="text-right">{{ __('Checked') }}</th><th class="text-right">{{ __('Defects') }}</th><th class="text-right">{{ __('Rework') }}</th><th class="text-right">{{ __('Reject') }}</th><th class="text-right">DHU</th></tr></thead><tbody>
            @forelse($byLine as $name => $x)<tr><td>{{ $name }}</td><td class="text-right">{{ n($x->checked) }}</td><td class="text-right">{{ n($x->defects) }}</td><td class="text-right">{{ n($x->rework) }}</td><td class="text-right">{{ n($x->reject) }}</td><td class="text-right font-medium {{ $x->dhu > 5 ? 'text-red-600' : 'text-green-700' }}">{{ n($x->dhu, 2) }}%</td></tr>@empty<tr><td colspan="6" class="text-center text-muted py-6">{{ __('No records found.') }}</td></tr>@endforelse
        </tbody></table></div>
        <div class="card p-4"><h3 class="font-semibold mb-2">{{ __('Top defects') }}</h3><div class="h-56"><canvas id="pareto"></canvas></div></div>
    </div>
    <div class="card">
        <form class="p-3 border-b border-line flex flex-wrap gap-2">
            <input type="date" name="from" value="{{ $from->toDateString() }}" class="input w-auto"><input type="date" name="to" value="{{ $to->toDateString() }}" class="input w-auto">
            <select name="line_id" class="input w-auto"><option value="">{{ __('Line') }}: {{ __('All') }}</option>@foreach(\App\Support\Options::lines() as $k => $v)<option value="{{ $k }}" @selected(request('line_id') == $k)>{{ $v }}</option>@endforeach</select>
            <button class="btn-light"><x-icon name="filter" class="w-4 h-4"/></button>
        </form>
        <div class="table-wrap"><table class="tbl">
            <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Type') }}</th><th>{{ __('Line') }}</th><th>{{ __('Order') }}</th><th>{{ __('Hour') }}</th><th class="text-right">{{ __('Checked') }}</th><th class="text-right">{{ __('Defects') }}</th><th class="text-right">DHU</th><th></th></tr></thead>
            <tbody>@forelse($rows as $i)<tr>
                <td>{{ fdate($i->date) }}</td><td>{{ label($i->type) }}</td><td>{{ $i->line?->name }}</td><td>{{ $i->order?->po_no }}</td><td>{{ $i->hour ? n($i->hour) : '' }}</td>
                <td class="text-right">{{ n($i->checked_qty) }}</td><td class="text-right">{{ n($i->defect_qty) }}</td><td class="text-right">{{ n(\App\Services\ProductionService::dhu($i->defect_qty, $i->checked_qty), 2) }}%</td>
                <td>@if(can('qc.delete'))<form method="post" action="{{ route('qc.destroy', $i) }}" onsubmit="return confirm('{{ __('Delete?') }}')">@csrf @method('delete')<button class="text-red-600"><x-icon name="trash" class="w-4 h-4"/></button></form>@endif</td>
            </tr>@empty<tr><td colspan="9" class="text-center text-muted py-8">{{ __('No records found.') }}</td></tr>@endforelse</tbody>
        </table></div><div class="p-3">{{ $rows->links() }}</div>
    </div>
    @push('scripts')<script>
        document.addEventListener('DOMContentLoaded', () => {
            const p = @js($pareto);
            erpChart(document.getElementById('pareto'), { type: 'bar', data: { labels: Object.keys(p), datasets: [{ label: @js(__('Defects')), data: Object.values(p), backgroundColor: '#b91c1c', borderRadius: 4 }] },
                options: { indexAxis: 'y', plugins: { legend: { display: false } }, scales: { x: { beginAtZero: true }, y: {} } } });
        });
    </script>@endpush
</x-app-layout>
