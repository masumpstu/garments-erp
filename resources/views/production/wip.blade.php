<x-app-layout :title="__('WIP Dashboard')">
    <x-page-header :title="__('WIP Dashboard')" icon="chart" :subtitle="fdate($date)">
        <form class="flex gap-2">
            <input type="date" name="date" value="{{ $date->toDateString() }}" class="input w-auto" onchange="this.form.submit()">
            <select name="unit_id" class="input w-auto" onchange="this.form.submit()"><option value="">{{ __('All units') }}</option>@foreach(\App\Support\Options::units() as $k => $v)<option value="{{ $k }}" @selected(request('unit_id') == $k)>{{ $v }}</option>@endforeach</select>
        </form>
    </x-page-header>
    @php $tDay = $rows->sum('target_day'); $out = $rows->sum('output'); $dhuRows = $rows->whereNotNull('dhu'); @endphp
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-4">
        <x-stat :label="__('Output today')" :value="n($out)" icon="shirt" :hint="__('Day target').' '.n($tDay)"/>
        <x-stat :label="__('Achievement')" :value="n($tDay ? round($out / max(1, $rows->sum(fn ($x) => $x->target_hour * $x->hours)) * 100, 1) : 0, 1).'%'" icon="target" :tone="$out >= $rows->sum(fn ($x) => $x->target_hour * $x->hours) ? 'green' : 'amber'" :hint="__('against target for hours run')"/>
        <x-stat :label="__('Avg. line efficiency')" :value="n(round($rows->where('output', '>', 0)->avg('efficiency') ?? 0, 1), 1).'%'" icon="chart"/>
        <x-stat :label="__('DHU')" :value="$dhuRows->count() ? n(round($dhuRows->avg('dhu'), 2), 2).'%' : '—'" icon="check-circle" :tone="$dhuRows->avg('dhu') > 5 ? 'red' : 'green'"/>
    </div>
    <div class="grid lg:grid-cols-3 gap-4 mb-4">
        <div class="card p-4 lg:col-span-2"><h3 class="font-semibold mb-2">{{ __('Hourly target vs actual (all lines)') }}</h3><div class="h-64"><canvas id="hourChart"></canvas></div></div>
        <div class="card"><div class="p-3 border-b border-line font-semibold">{{ __('Lines') }}</div>
            <table class="tbl"><thead><tr><th>{{ __('Line') }}</th><th class="text-right">{{ __('Output') }}</th><th class="text-right">{{ __('Eff.') }}</th><th class="text-right">DHU</th></tr></thead><tbody>
            @foreach($rows as $x)<tr>
                <td><a class="text-primary" href="{{ route('production.hourly', ['line_id' => $x->line->id, 'date' => $date->toDateString()]) }}">{{ $x->line->name }}</a><div class="text-xs text-muted">{{ $x->orders->pluck('po_no')->join(', ') ?: __('No plan') }}</div></td>
                <td class="text-right">{{ n($x->output) }}<div class="text-xs text-muted">/ {{ n($x->target_day) }}</div></td>
                <td class="text-right {{ $x->efficiency >= 60 ? 'text-green-700' : ($x->efficiency >= 45 ? 'text-amber-600' : 'text-red-600') }}">{{ n($x->efficiency, 1) }}%</td>
                <td class="text-right {{ ($x->dhu ?? 0) > 5 ? 'text-red-600' : '' }}">{{ $x->dhu === null ? '—' : n($x->dhu, 2).'%' }}</td>
            </tr>@endforeach</tbody></table>
        </div>
    </div>
    <div class="card"><div class="p-3 border-b border-line font-semibold">{{ __('Order-wise WIP') }}</div>
        <div class="table-wrap"><table class="tbl">
            <thead><tr><th>{{ __('Order') }}</th><th class="text-right">{{ __('Order qty') }}</th><th class="text-right">{{ __('Cut') }}</th><th class="text-right">{{ __('Sewing input') }}</th><th class="text-right">{{ __('Sewn') }}</th><th class="text-right">{{ __('Finished') }}</th><th class="text-right">{{ __('Packed') }}</th><th class="text-right">{{ __('Shipped') }}</th><th class="text-right">{{ __('WIP in lines') }}</th><th class="w-40">{{ __('Progress') }}</th></tr></thead>
            <tbody>@forelse($wip as $w)<tr>
                <td><a class="text-primary font-medium" href="{{ route('orders.show', $w->order) }}">{{ $w->order->po_no }}</a><div class="text-xs text-muted">{{ $w->order->style?->style_no }} · {{ fdate($w->order->shipment_date) }}</div></td>
                <td class="text-right">{{ n($w->qty) }}</td><td class="text-right">{{ n($w->cut) }}</td><td class="text-right">{{ n($w->input) }}</td><td class="text-right">{{ n($w->sewn) }}</td>
                <td class="text-right">{{ n($w->finished) }}</td><td class="text-right">{{ n($w->packed) }}</td><td class="text-right">{{ n($w->shipped) }}</td><td class="text-right font-medium">{{ n($w->wip_sew) }}</td>
                <td><div class="h-2 rounded-full bg-subtle overflow-hidden"><div class="h-full bg-[var(--c-primary)]" style="width: {{ $w->pct }}%"></div></div><div class="text-xs text-muted mt-1">{{ n($w->pct) }}% {{ __('packed') }}</div></td>
            </tr>@empty<tr><td colspan="10" class="text-center text-muted py-8">{{ __('No running orders.') }}</td></tr>@endforelse</tbody>
        </table></div>
    </div>
    @push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const d = @js($chart);
            erpChart(document.getElementById('hourChart'), { type: 'bar', data: { labels: d.labels, datasets: [
                { type: 'line', label: @js(__('Target')), data: d.target, borderColor: '#b45309', backgroundColor: '#b45309', tension: 0, pointRadius: 2 },
                { label: @js(__('Actual')), data: d.actual, backgroundColor: getComputedStyle(document.documentElement).getPropertyValue('--c-primary').trim() || '#0f766e', borderRadius: 4 },
            ] }, options: { plugins: { legend: { position: 'bottom' } }, scales: { y: { beginAtZero: true } } } });
        });
    </script>
    @endpush
</x-app-layout>
