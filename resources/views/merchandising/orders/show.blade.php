@php $MS = \App\Services\MerchandisingService::class; $left = $MS::daysLeft($order); $tab = request('tab', 'overview'); @endphp
<x-app-layout :title="__('Order').' '.$order->po_no">
    <x-page-header :title="$order->po_no.' — '.$order->style?->style_no" icon="shirt" :subtitle="$order->buyer?->name.' · '.n($order->quantity).' '.__('pcs').' · '.__('Shipment').' '.fdate($order->shipment_date)">
        @if(can('merchandising.edit'))<a href="{{ route('orders.edit', $order) }}" class="btn-light"><x-icon name="edit" class="w-4 h-4"/>{{ __('Edit') }}</a>@endif
        @if(can('merchandising.delete'))<form method="post" action="{{ route('orders.destroy', $order) }}" onsubmit="return confirm('{{ __('Delete this record?') }}')">@csrf @method('delete')<button class="btn-light text-red-600"><x-icon name="trash" class="w-4 h-4"/></button></form>@endif
    </x-page-header>

    <div class="grid grid-cols-2 md:grid-cols-5 gap-3 mb-4">
        <x-stat :label="__('Quantity')" :value="n($order->quantity)" icon="box"/>
        <x-stat :label="__('Order value')" :value="$order->currency.' '.number_format($order->quantity * $order->fob)" icon="banknote"/>
        <x-stat :label="__('Days to shipment')" :value="n($left)" icon="ship" :tone="$left < 0 ? 'red' : ($left <= 14 ? 'accent' : null)"/>
        <x-stat :label="__('Margin')" :value="$totals ? n($totals['profit_pct'], 2).'%' : '—'" icon="chart" :tone="$totals && $totals['profit_pct'] < 0 ? 'red' : null"/>
        <x-stat :label="__('TNA delayed')" :value="n($tna->filter(fn($t) => $MS::tnaState($t) === 'delayed')->count())" icon="alert" tone="red"/>
    </div>

    <div x-data="{ tab: '{{ $tab }}' }">
        <div class="flex gap-1 mb-3 overflow-x-auto no-print">
            @foreach(['overview' => 'Overview', 'costing' => 'Pre-costing', 'bom' => 'BOM', 'tna' => 'TNA', 'samples' => 'Samples'] as $k => $l)
                <button type="button" @click="tab = '{{ $k }}'" :class="tab === '{{ $k }}' ? 'btn-primary' : 'btn-light'" class="btn-sm">{{ __($l) }}</button>
            @endforeach
        </div>

        <div x-show="tab === 'overview'" class="grid lg:grid-cols-3 gap-4">
            <div class="card card-pad space-y-2 text-sm">
                @if($order->style?->image)<img src="{{ asset('storage/'.$order->style->image) }}" class="w-full max-h-72 object-contain rounded-lg border border-line">@endif
                <div><span class="text-muted">{{ __('Style') }}:</span> {{ $order->style?->label }}</div>
                <div><span class="text-muted">{{ __('Season') }}:</span> {{ $order->style?->season?->name ?? '—' }}</div>
                <div><span class="text-muted">{{ __('Product') }}:</span> {{ $order->style?->product_type ?? '—' }} · SMV {{ n($order->style?->smv, 2) }}</div>
                <div><span class="text-muted">{{ __('Fabric') }}:</span> {{ $order->style?->fabric_details ?? '—' }}</div>
                <div><span class="text-muted">FOB:</span> {{ $order->currency }} {{ n($order->fob, 4) }}</div>
                <div><span class="text-muted">{{ __('Order date') }}:</span> {{ fdate($order->order_date) }}</div>
                <div><span class="text-muted">{{ __('Status') }}:</span> <x-status :value="$order->status"/></div>
                @if($order->remarks)<div class="text-muted whitespace-pre-line">{{ $order->remarks }}</div>@endif
            </div>
            <div class="card lg:col-span-2"><div class="p-3 font-semibold border-b border-line">{{ __('Color × size quantity') }}</div>
                @php $sizes = $order->sizes(); $colors = $order->colors(); $q = $order->breakdowns->keyBy(fn($b) => $b->color.'|'.$b->size); @endphp
                <div class="table-wrap"><table class="tbl text-sm">
                    <thead><tr><th>{{ __('Color') }}</th>@foreach($sizes as $s)<th class="text-right">{{ $s }}</th>@endforeach<th class="text-right">{{ __('Total') }}</th></tr></thead>
                    <tbody>@foreach($colors as $c)<tr><td class="font-medium">{{ $c }}</td>@foreach($sizes as $s)<td class="text-right">{{ n($q[$c.'|'.$s]->quantity ?? 0) }}</td>@endforeach<td class="text-right font-semibold">{{ n($order->breakdowns->where('color', $c)->sum('quantity')) }}</td></tr>@endforeach</tbody>
                    <tfoot><tr class="font-semibold"><td>{{ __('Total') }}</td>@foreach($sizes as $s)<td class="text-right">{{ n($order->breakdowns->where('size', $s)->sum('quantity')) }}</td>@endforeach<td class="text-right">{{ n($order->quantity) }}</td></tr></tfoot>
                </table></div>
            </div>
        </div>

        <div x-show="tab === 'costing'" x-cloak class="card card-pad">
            <div class="flex flex-wrap gap-2 mb-3">
                @if(can('merchandising.edit') && $order->costing?->status !== 'approved')<a href="{{ route('orders.costing', $order) }}" class="btn-primary"><x-icon name="calculator" class="w-4 h-4"/>{{ $order->costing ? __('Edit costing') : __('Make costing') }}</a>@endif
                @if($order->costing)
                    <a target="_blank" href="{{ route('orders.costing.pdf', $order) }}" class="btn-light"><x-icon name="printer" class="w-4 h-4"/>PDF</a>
                    @if($order->costing->status !== 'approved' && can('merchandising.approve'))<form method="post" action="{{ route('orders.costing.approve', $order) }}">@csrf<button class="btn-light"><x-icon name="check" class="w-4 h-4"/>{{ __('Approve costing') }}</button></form>@endif
                    <x-status :value="$order->costing->status"/>
                @endif
            </div>
            @if($totals)
                <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3 text-sm">
                    @foreach(['fabric' => 'Fabric', 'trims' => 'Trims & accessories', 'processing' => 'CM + wash/print/embroidery', 'commercial' => 'Commercial', 'commission' => 'Commission', 'total_cost_per_dozen' => 'Total cost / dozen', 'fob_per_dozen' => 'FOB / dozen', 'profit_per_dozen' => 'Margin / dozen'] as $k => $l)
                        <div class="rounded-lg border border-line p-3"><div class="text-muted text-xs">{{ __($l) }}</div><div class="text-lg font-semibold {{ $k === 'profit_per_dozen' && $totals[$k] < 0 ? 'text-red-600' : '' }}">{{ $order->currency }} {{ n($totals[$k], 2) }}</div></div>
                    @endforeach
                </div>
                <div class="mt-3 text-sm">{{ __('Order margin') }}: <b>{{ $order->currency }} {{ number_format($totals['order_profit']) }}</b> ({{ n($totals['profit_pct'], 2) }}%)</div>
            @else<div class="text-muted text-sm">{{ __('No costing yet.') }}</div>@endif
        </div>

        <div x-show="tab === 'bom'" x-cloak class="card">
            <div class="p-3 flex gap-2 border-b border-line items-center"><div class="font-semibold flex-1">{{ __('Bill of materials') }} <span class="text-xs text-muted font-normal">{{ __('required = dozens × consumption × (1 + wastage)') }}</span></div>
                @if(can('merchandising.edit') && $order->costing)<form method="post" action="{{ route('orders.bom.generate', $order) }}">@csrf<button class="btn-light btn-sm"><x-icon name="refresh" class="w-3.5 h-3.5"/>{{ __('Rebuild from costing') }}</button></form>@endif
            </div>
            <div class="table-wrap"><table class="tbl text-sm">
                <thead><tr><th>{{ __('Type') }}</th><th>{{ __('Description') }}</th><th>{{ __('Store item') }}</th><th class="text-right">{{ __('Cons./dz') }}</th><th class="text-right">{{ __('Wastage %') }}</th><th class="text-right">{{ __('Required') }}</th><th class="text-right">{{ __('Rate') }}</th><th class="text-right">{{ __('Value') }}</th></tr></thead>
                <tbody>@forelse($order->bomItems as $b)
                    <tr><td>{{ label($b->category) }}</td><td>{{ $b->description }}</td><td>{{ $b->item?->name ?? '—' }}</td><td class="text-right">{{ n($b->consumption_per_dozen, 3) }}</td><td class="text-right">{{ n($b->wastage_pct, 1) }}</td><td class="text-right font-semibold">{{ n($b->required_qty, 2) }} {{ $b->uom }}</td><td class="text-right">{{ n($b->rate, 3) }}</td><td class="text-right">{{ number_format($b->required_qty * $b->rate, 2) }}</td></tr>
                @empty<tr><td colspan="8" class="text-center text-muted py-6">{{ __('Save the costing to build the BOM.') }}</td></tr>@endforelse</tbody>
            </table></div>
        </div>

        <div x-show="tab === 'tna'" x-cloak class="card">
            <form method="post" action="{{ route('orders.tna.generate', $order) }}" class="p-3 flex flex-wrap gap-2 border-b border-line items-center">@csrf
                <div class="font-semibold flex-1">{{ __('Time & Action plan') }}</div>
                @if(can('merchandising.edit'))
                <select name="tna_template_id" class="input w-auto py-1.5">@foreach(\App\Models\TnaTemplate::pluck('name', 'id') as $k => $v)<option value="{{ $k }}" @selected($order->tna_template_id == $k)>{{ $v }}</option>@endforeach</select>
                <button class="btn-light btn-sm"><x-icon name="refresh" class="w-3.5 h-3.5"/>{{ __('Plan from template') }}</button>
                @endif
            </form>
            @php
                $start = $tna->min('planned_start') ?? $order->order_date; $start = \Carbon\Carbon::parse(min($start, $order->order_date))->startOfDay();
                $end = \Carbon\Carbon::parse(max($order->shipment_date, $tna->max('planned_date') ?? $order->shipment_date))->startOfDay(); $span = max(1, $start->diffInDays($end) + 1);
                $pos = fn($d) => round(max(0, $start->diffInDays(\Carbon\Carbon::parse($d)->startOfDay(), false)) / $span * 100, 2);
            @endphp
            <div class="table-wrap"><table class="tbl text-sm">
                <thead><tr><th>{{ __('Task') }}</th><th>{{ __('Responsible') }}</th><th>{{ __('Planned') }}</th><th>{{ __('Actual') }}</th><th class="w-[35%]">{{ __('Timeline') }}</th><th>{{ __('Status') }}</th></tr></thead>
                <tbody>@forelse($tna as $t)
                    @php $st = $MS::tnaState($t); $color = ['done' => 'bg-green-500', 'done_late' => 'bg-amber-500', 'delayed' => 'bg-red-500', 'due_soon' => 'bg-amber-400', 'pending' => 'bg-sky-400'][$st]; @endphp
                    <tr>
                        <td class="font-medium">{{ $t->task }}</td><td>{{ __($t->responsible ?? "") }}</td><td class="whitespace-nowrap">{{ fdate($t->planned_date) }}</td>
                        <td>@if(can('merchandising.edit'))<form method="post" action="{{ route('tna-tasks.update', $t) }}" class="flex gap-1">@csrf @method('put')<input type="date" name="actual_date" value="{{ $t->actual_date?->toDateString() }}" class="input py-1 w-36" onchange="this.form.submit()"></form>@else{{ fdate($t->actual_date) }}@endif</td>
                        <td><div class="relative h-4 bg-subtle rounded">
                            <div class="absolute top-0 h-4 rounded {{ $color }}" style="left: {{ $pos($t->planned_start ?? $t->planned_date) }}%; width: {{ max(1, $pos($t->planned_date) - $pos($t->planned_start ?? $t->planned_date) + 100 / $span) }}%"></div>
                            <div class="absolute -top-0.5 h-5 w-0.5 bg-red-600" style="left: {{ $pos(today()) }}%" title="{{ __('Today') }}"></div>
                        </div></td>
                        <td><span class="badge {{ ['done' => 'badge-green', 'done_late' => 'badge-amber', 'delayed' => 'badge-red', 'due_soon' => 'badge-amber', 'pending' => 'badge-gray'][$st] }}">{{ label($st) }}</span></td>
                    </tr>
                @empty<tr><td colspan="6" class="text-center text-muted py-6">{{ __('No TNA plan yet. Choose a template above.') }}</td></tr>@endforelse</tbody>
            </table></div>
        </div>

        <div x-show="tab === 'samples'" x-cloak class="card">
            <div class="p-3 flex border-b border-line"><div class="font-semibold flex-1">{{ __('Samples') }}</div>@if(can('merchandising.create'))<a href="{{ route('res.create', ['samples', 'style_id' => $order->style_id, 'order_id' => $order->id]) }}" class="btn-light btn-sm"><x-icon name="plus" class="w-3.5 h-3.5"/>{{ __('Add sample') }}</a>@endif</div>
            <div class="table-wrap"><table class="tbl text-sm">
                <thead><tr><th>{{ __('Type') }}</th><th>{{ __('Sent on') }}</th><th>{{ __('Feedback on') }}</th><th>{{ __('Status') }}</th><th>{{ __('Buyer comments') }}</th></tr></thead>
                <tbody>@forelse($samples as $s)<tr><td>{{ label($s->type) }}</td><td>{{ fdate($s->sent_date) }}</td><td>{{ fdate($s->feedback_date) }}</td><td><x-status :value="$s->status"/></td><td class="text-xs">{{ $s->comments }}</td></tr>
                @empty<tr><td colspan="5" class="text-center text-muted py-6">{{ __('No records found.') }}</td></tr>@endforelse</tbody>
            </table></div>
        </div>
    </div>
</x-app-layout>
