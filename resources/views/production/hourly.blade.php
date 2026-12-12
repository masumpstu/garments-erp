<x-app-layout :title="__('Hourly Sewing Output')">
    <x-page-header :title="__('Hourly Sewing Output')" icon="mobile" :subtitle="__('Enter each hour\'s output from the line. Works on a phone.')"/>
    <form class="card p-3 mb-4 grid grid-cols-2 gap-2 max-w-xl">
        <select name="line_id" class="input" onchange="this.form.submit()">@foreach($lines as $l)<option value="{{ $l->id }}" @selected($lineId == $l->id)>{{ $l->name }}</option>@endforeach</select>
        <input type="date" name="date" value="{{ $date->toDateString() }}" max="{{ today()->toDateString() }}" class="input" onchange="this.form.submit()">
    </form>
    @if($plans->isEmpty())
        <div class="card p-6 text-center text-muted max-w-xl">{{ __('This line has no plan for the day.') }} @if(can('production.create'))<a class="text-primary underline" href="{{ route('line-plans.index', ['date' => $date->toDateString()]) }}">{{ __('Make the line plan') }}</a>@endif</div>
    @else
        @php $plan = $plans->first(); $hours = (int) ceil((float) $plan->working_hours); $done = $outs->groupBy('hour'); @endphp
        <div class="grid grid-cols-3 gap-2 max-w-xl mb-4">
            <x-stat :label="__('Output')" :value="n($day->output ?? 0)" icon="shirt" :hint="__('Target').' '.n($day->target_day ?? 0)"/>
            <x-stat :label="__('Efficiency')" :value="n($day->efficiency ?? 0, 1).'%'" icon="chart"/>
            <x-stat :label="__('Per hour')" :value="n($plan->hourly_target)" icon="target" :hint="'SMV '.n($plan->smv, 2)"/>
        </div>
        @if(can('production.create'))
        <form method="post" action="{{ route('production.hourly.save') }}" class="card p-4 max-w-xl space-y-3" x-data="{ hour: {{ min($hours, ($done->keys()->max() ?? 0) + 1) }} }">@csrf
            <input type="hidden" name="line_id" value="{{ $lineId }}"><input type="hidden" name="date" value="{{ $date->toDateString() }}">
            @if($plans->count() > 1)
                <x-field name="order_id" label="Order" type="select" :options="$plans->mapWithKeys(fn ($p) => [$p->order_id => $p->order?->po_no.' · '.$p->order?->style?->style_no])->all()" :empty="false"/>
            @else
                <input type="hidden" name="order_id" value="{{ $plan->order_id }}"><p class="text-sm">{{ __('Order') }}: <b>{{ $plan->order?->po_no }}</b> · {{ $plan->order?->style?->style_no }}</p>
            @endif
            <div><label class="label">{{ __('Hour') }}</label>
                <div class="grid grid-cols-6 gap-1">@for($h = 1; $h <= max($hours, 12); $h++)
                    <button type="button" @click="hour = {{ $h }}" :class="hour === {{ $h }} ? 'bg-[var(--c-primary)] text-white' : '{{ $done->has($h) ? 'bg-green-100 text-green-800' : 'bg-subtle' }}'" class="rounded-lg py-2 text-sm font-medium">{{ n($h) }}</button>
                @endfor</div><input type="hidden" name="hour" :value="hour">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="label">{{ __('Good pcs this hour') }}</label><input type="number" name="qty" min="0" inputmode="numeric" class="input text-2xl py-3 text-center" required autofocus></div>
                <div><label class="label">{{ __('Defects') }}</label><input type="number" name="defect_qty" min="0" inputmode="numeric" class="input text-2xl py-3 text-center" value="0"></div>
            </div>
            <button class="btn-primary w-full justify-center py-3"><x-icon name="check" class="w-5 h-5"/>{{ __('Save hour') }}</button>
        </form>
        @endif
        <div class="card max-w-xl mt-4"><table class="tbl">
            <thead><tr><th>{{ __('Hour') }}</th><th class="text-right">{{ __('Target') }}</th><th class="text-right">{{ __('Actual') }}</th><th class="text-right">{{ __('Defects') }}</th><th class="text-right">{{ __('Variance') }}</th></tr></thead>
            <tbody>@for($h = 1; $h <= max($hours, $done->keys()->max() ?? 0); $h++) @php $q = (int) ($done[$h] ?? collect())->sum('qty'); $t = (int) $plans->sum('hourly_target'); @endphp
                <tr class="{{ $h > $hours ? 'bg-amber-50 dark:bg-amber-900/20' : '' }}"><td>{{ n($h) }} @if($h > $hours)<span class="badge badge-amber">OT</span>@endif</td><td class="text-right">{{ n($t) }}</td>
                    <td class="text-right font-medium">{{ $done->has($h) ? n($q) : '—' }}</td><td class="text-right">{{ $done->has($h) ? n(($done[$h])->sum('defect_qty')) : '' }}</td>
                    <td class="text-right {{ $q - $t < 0 ? 'text-red-600' : 'text-green-700' }}">{{ $done->has($h) ? n($q - $t) : '' }}</td></tr>
            @endfor</tbody>
        </table></div>
    @endif
</x-app-layout>
