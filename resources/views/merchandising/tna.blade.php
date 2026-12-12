@php $MS = \App\Services\MerchandisingService::class; $span = max(1, $from->diffInDays($to) + 1); $pos = fn($d) => round(min($span, max(0, $from->diffInDays(\Carbon\Carbon::parse($d)->startOfDay(), false))) / $span * 100, 2); @endphp
<x-app-layout :title="__('TNA Calendar')">
    <x-page-header :title="__('TNA Calendar')" icon="calendar" :subtitle="__('Time & Action plan of all running orders. Red = late, amber = due within :n days.', ['n' => n(setting('tna_alert_days', 3))])"/>
    <div class="grid lg:grid-cols-2 gap-4 mb-4">
        <div class="card"><div class="p-3 font-semibold border-b border-line text-red-700">{{ __('Delayed tasks') }} ({{ n($alerts->count()) }})</div>
            <div class="max-h-72 overflow-auto"><table class="tbl text-sm"><tbody>@forelse($alerts as $t)
                <tr><td><a class="text-primary" href="{{ route('orders.show', [$t->order_id, 'tab' => 'tna']) }}">{{ $t->order?->po_no }}</a> <span class="text-xs text-muted">{{ $t->order?->style?->style_no }}</span></td><td>{{ $t->task }}</td><td class="whitespace-nowrap">{{ fdate($t->planned_date) }}</td><td class="text-red-600 whitespace-nowrap">{{ __(':n days late', ['n' => n((int) round($t->planned_date->diffInDays(today())))]) }}</td></tr>
            @empty<tr><td class="text-center text-muted py-6">{{ __('Nothing is late.') }}</td></tr>@endforelse</tbody></table></div></div>
        <div class="card"><div class="p-3 font-semibold border-b border-line text-amber-700">{{ __('Due soon') }} ({{ n($soon->count()) }})</div>
            <div class="max-h-72 overflow-auto"><table class="tbl text-sm"><tbody>@forelse($soon as $t)
                <tr><td><a class="text-primary" href="{{ route('orders.show', [$t->order_id, 'tab' => 'tna']) }}">{{ $t->order?->po_no }}</a></td><td>{{ $t->task }}</td><td>{{ $t->responsible }}</td><td class="whitespace-nowrap">{{ fdate($t->planned_date) }}</td></tr>
            @empty<tr><td class="text-center text-muted py-6">{{ __('Nothing due in the next days.') }}</td></tr>@endforelse</tbody></table></div></div>
    </div>
    <div class="card">
        <form class="p-3 flex flex-wrap gap-2 border-b border-line">
            <select name="buyer_id" class="input w-auto" onchange="this.form.submit()"><option value="">{{ __('Buyer') }}: {{ __('All') }}</option>@foreach(\App\Support\Options::buyers() as $k => $v)<option value="{{ $k }}" @selected(request('buyer_id') == $k)>{{ $v }}</option>@endforeach</select>
            <input type="date" name="from" value="{{ $from->toDateString() }}" class="input w-auto"><input type="date" name="to" value="{{ $to->toDateString() }}" class="input w-auto"><button class="btn-light">{{ __('Show') }}</button>
        </form>
        <div class="p-3 overflow-x-auto">
            <div class="min-w-[800px]">
                <div class="relative h-6 ml-48 text-[10px] text-muted border-b border-line">
                    @for($m = $from->copy()->startOfMonth(); $m->lte($to); $m->addMonth())
                        @if($m->gte($from))<div class="absolute border-l border-line h-full pl-1" style="left: {{ $pos($m) }}%">{{ fmonth($m) }}</div>@endif
                    @endfor
                </div>
                @forelse($orders as $o)
                    <div class="flex items-center border-b border-line/60 py-1.5">
                        <div class="w-48 shrink-0 text-sm pr-2"><a class="text-primary font-medium" href="{{ route('orders.show', [$o, 'tab' => 'tna']) }}">{{ $o->po_no }}</a><div class="text-xs text-muted truncate">{{ $o->style?->style_no }} · {{ $o->buyer?->name }}</div></div>
                        <div class="relative flex-1 h-8 bg-subtle/50 rounded">
                            <div class="absolute top-3 h-2 rounded bg-primary/25" style="left: {{ $pos($o->order_date) }}%; width: {{ max(0.5, $pos($o->shipment_date) - $pos($o->order_date)) }}%"></div>
                            @foreach($o->tnaTasks as $t)
                                @php $st = $MS::tnaState($t); @endphp
                                <div class="absolute top-1.5 h-5 w-1.5 rounded-sm {{ ['done' => 'bg-green-500', 'done_late' => 'bg-amber-500', 'delayed' => 'bg-red-500', 'due_soon' => 'bg-amber-400', 'pending' => 'bg-sky-400'][$st] }}" style="left: {{ $pos($t->planned_date) }}%" title="{{ $t->task }} · {{ fdate($t->planned_date) }} · {{ label($st) }}"></div>
                            @endforeach
                            <div class="absolute top-0 h-8 w-0.5 bg-black dark:bg-white" style="left: {{ $pos($o->shipment_date) }}%" title="{{ __('Shipment') }} {{ fdate($o->shipment_date) }}"></div>
                            <div class="absolute top-0 h-8 w-0.5 bg-red-600" style="left: {{ $pos(today()) }}%"></div>
                        </div>
                    </div>
                @empty<div class="text-center text-muted py-8">{{ __('No running orders.') }}</div>@endforelse
                <div class="flex flex-wrap gap-3 text-xs mt-3 ml-48">
                    @foreach(['bg-green-500' => 'done', 'bg-amber-500' => 'done_late', 'bg-red-500' => 'delayed', 'bg-amber-400' => 'due_soon', 'bg-sky-400' => 'pending'] as $c => $l)<span class="inline-flex items-center gap-1"><span class="w-3 h-3 rounded-sm {{ $c }}"></span>{{ label($l) }}</span>@endforeach
                    <span class="inline-flex items-center gap-1"><span class="w-0.5 h-3 bg-red-600"></span>{{ __('Today') }}</span><span class="inline-flex items-center gap-1"><span class="w-0.5 h-3 bg-black dark:bg-white"></span>{{ __('Shipment') }}</span>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
