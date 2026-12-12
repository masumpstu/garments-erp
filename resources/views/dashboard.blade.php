<x-app-layout :title="__('Dashboard')">
    <x-page-header :title="__('Dashboard')" icon="home" :subtitle="__('Hello, :name', ['name' => auth()->user()->name])"/>

    @if($alerts->isNotEmpty())
        <div class="card mb-5">
            <div class="p-3 border-b border-line flex items-center gap-2 font-semibold"><x-icon name="bell" class="w-4 h-4 text-accent"/>{{ __('Needs attention') }}</div>
            <div class="grid md:grid-cols-2 xl:grid-cols-3 gap-px bg-line">
                @foreach($alerts as $al)
                    <a href="{{ $al['url'] }}" class="bg-surface p-3 flex gap-3 hover:bg-subtle">
                        <span class="mt-1 h-2.5 w-2.5 shrink-0 rounded-full {{ ['danger' => 'bg-red-600', 'warning' => 'bg-amber-500', 'info' => 'bg-sky-500'][$al['level']] }}"></span>
                        <span class="min-w-0"><span class="block text-sm font-medium">{{ $al['title'] }}: {{ n($al['count']) }}</span>@if($al['detail'])<span class="block text-xs text-muted truncate">{{ $al['detail'] }}</span>@endif</span>
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    @if(in_array('hr', $blocks))
        <h3 class="font-heading font-semibold mb-2">{{ __('People and attendance') }} <span class="text-sm text-muted font-normal">· {{ fdate($att['date']) }}</span></h3>
        <div class="grid grid-cols-2 lg:grid-cols-6 gap-3 mb-4">
            <x-stat :label="__('Workers')" :value="n($hr['workers'])" icon="users" :hint="__('Staff').': '.n($hr['staff'])" :href="route('employees.index')"/>
            <x-stat :label="__('Female')" :value="n($hr['female'])" icon="user" :hint="($hr['workers'] + $hr['staff']) ? n(round($hr['female'] / ($hr['workers'] + $hr['staff']) * 100)).'%' : ''"/>
            <x-stat :label="__('Present')" :value="n($att['present'])" icon="check-circle" :href="route('attendance.index', ['date' => $att['date']->toDateString()])"/>
            <x-stat :label="__('Absent')" :value="n($att['absent'])" icon="x-circle" tone="red" :hint="__('Leave').': '.n($att['leave'])"/>
            <x-stat :label="__('Late')" :value="n($att['late'])" icon="clock" tone="accent"/>
            <x-stat :label="__('OT hours this month')" :value="n($att['ot_hours'])" icon="history" :tone="$att['ot_flags'] ? 'red' : 'primary'" :hint="$att['ot_flags'] ? __('Red flags today').': '.n($att['ot_flags']) : __('No red flags today')"/>
        </div>
        <div class="grid lg:grid-cols-3 gap-4 mb-6">
            <div class="card p-4 lg:col-span-2"><div class="text-sm font-medium mb-2">{{ __('Attendance, last 14 days') }}</div><div class="h-64"><canvas id="attChart"></canvas></div></div>
            <div class="card p-4"><div class="text-sm font-medium mb-2">{{ __('Headcount by department') }}</div><div class="h-64"><canvas id="deptChart"></canvas></div></div>
        </div>
    @endif

    @if(in_array('production', $blocks))
        <h3 class="font-heading font-semibold mb-2">{{ __('Production') }} <span class="text-sm text-muted font-normal">· {{ fdate($prod['date']) }}</span></h3>
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-4">
            <x-stat :label="__('Sewing output')" :value="n($prod['output'])" icon="shirt" :hint="__('Target so far').': '.n($prod['target'])" :href="route('production.hourly')"/>
            <x-stat :label="__('Achievement')" :value="$prod['target'] ? n(round($prod['output'] / $prod['target'] * 100)).'%' : '—'" icon="target"/>
            <x-stat :label="__('Average efficiency')" :value="n(round($prod['eff'], 1), 1).'%'" icon="chart" :hint="__('Goal').': '.n(setting('line_target_efficiency', 65)).'%'"/>
            <x-stat :label="__('DHU')" :value="$prod['dhu'] !== null ? n(round($prod['dhu'], 2), 2).'%' : '—'" icon="alert" :tone="($prod['dhu'] ?? 0) > 5 ? 'red' : 'primary'" :href="route('qc.index')"/>
        </div>
        <div class="grid lg:grid-cols-2 gap-4 mb-6">
            <div class="card p-4"><div class="text-sm font-medium mb-2">{{ __('Line output against target') }}</div><div class="h-64"><canvas id="lineChart"></canvas></div></div>
            <div class="card p-4"><div class="text-sm font-medium mb-2">{{ __('Daily sewing output') }}</div><div class="h-64"><canvas id="outChart"></canvas></div></div>
        </div>
    @endif

    @if(in_array('merch', $blocks))
        <h3 class="font-heading font-semibold mb-2">{{ __('Orders') }}</h3>
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-4">
            <x-stat :label="__('Running orders')" :value="n($merch['running'])" icon="shirt" :href="route('orders.index')"/>
            <x-stat :label="__('Running quantity')" :value="n($merch['qty'])" icon="box"/>
            <x-stat :label="__('Running order value')" :value="'৳ '.n($merch['value'])" icon="banknote"/>
            <x-stat :label="__('TNA tasks late')" :value="n($merch['tna_late'])" icon="calendar" :tone="$merch['tna_late'] ? 'red' : 'primary'" :href="route('tna.index')"/>
        </div>
        <div class="grid lg:grid-cols-2 gap-4 mb-6">
            <div class="card">
                <div class="p-3 border-b border-line text-sm font-medium">{{ __('Shipments in the next 45 days') }}</div>
                <div class="table-wrap"><table class="tbl"><tbody>
                    @forelse($merch['upcoming'] as $o)<tr>
                        <td><a class="text-primary" href="{{ route('orders.show', $o) }}">{{ $o->po_no }}</a><div class="text-xs text-muted">{{ $o->buyer?->name }} · {{ $o->style?->style_no }}</div></td>
                        <td class="text-right">{{ n($o->quantity) }}</td><td class="text-right">{{ fdate($o->shipment_date) }}<div class="text-xs text-muted">{{ __(':n days', ['n' => n((int) round(today()->diffInDays($o->shipment_date, false)))]) }}</div></td>
                    </tr>@empty<tr><td class="text-center text-muted py-6">{{ __('No shipments due.') }}</td></tr>@endforelse
                </tbody></table></div>
            </div>
            @isset($wip)
                <div class="card">
                    <div class="p-3 border-b border-line text-sm font-medium flex justify-between">{{ __('Order progress (packed)') }}<a class="text-primary text-xs" href="{{ route('production.wip') }}">{{ __('WIP') }} →</a></div>
                    <div class="p-3 space-y-3">
                        @forelse($wip as $w)
                            <div><div class="flex justify-between text-sm"><span>{{ $w->order->po_no }}</span><span class="text-muted">{{ n($w->packed) }} / {{ n($w->qty) }}</span></div>
                                <div class="h-2 rounded-full bg-subtle overflow-hidden mt-1"><div class="h-full bg-primary" style="width: {{ $w->pct }}%"></div></div>
                                <div class="text-xs text-muted mt-0.5">{{ __('Cut') }} {{ n($w->cut) }} · {{ __('Sewn') }} {{ n($w->sewn) }} · {{ __('Shipped') }} {{ n($w->shipped) }}</div></div>
                        @empty<div class="text-center text-muted py-4">{{ __('No running orders.') }}</div>@endforelse
                    </div>
                </div>
            @endisset
        </div>
    @endif

    <div class="grid md:grid-cols-2 xl:grid-cols-4 gap-3 mb-6">
        @if(in_array('payroll', $blocks) && $payroll)
            <x-stat :label="__('Payroll').' · '.fmonth($payroll['run']->month)" :value="'৳ '.n($payroll['net'])" icon="wallet" :hint="label($payroll['run']->status).' · '.n($payroll['count']).' '.__('employees').' · OT ৳ '.n($payroll['ot'])" :href="route('payroll.show', $payroll['run'])"/>
        @endif
        @if(in_array('store', $blocks))
            <x-stat :label="__('Stock value')" :value="'৳ '.n($store['value'])" icon="box" :hint="__('Low stock items').': '.n($store['low'])" :tone="$store['low'] ? 'accent' : 'primary'" :href="route('stock.index')"/>
            <x-stat :label="__('Open purchase orders')" :value="n($store['po_open'])" icon="truck" :hint="__('Draft').': '.n($store['po_draft'])" :href="route('purchase-orders.index')"/>
        @endif
        @if(in_array('commercial', $blocks))
            <x-stat :label="__('Open export LC value')" :value="'$ '.n($commercial['lc_open'])" icon="ship" :hint="__('Shipped this month').': '.n($commercial['ship_month']).' '.__('pcs').' · '.__('Due in 30 days').': '.n($commercial['ship_due'])" :href="route('commercial.index')"/>
        @endif
        @if(in_array('accounts', $blocks))
            <x-stat :label="__('Cash and bank')" :value="'৳ '.n($acc['cash'])" icon="banknote" :href="route('accounts.ledger')"/>
            <x-stat :label="__('Receivable from buyers')" :value="'৳ '.n($acc['receivable'])" icon="file" :hint="__('Payable to suppliers').': ৳ '.n($acc['payable'])"/>
            <x-stat :label="__('This month: income less expense')" :value="'৳ '.n($acc['income'] - $acc['expense'])" icon="chart" :tone="$acc['income'] >= $acc['expense'] ? 'primary' : 'red'" :hint="__('Salary payable').': ৳ '.n($acc['salary'])" :href="route('accounts.trial-balance')"/>
        @endif
    </div>

    @push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const primary = getComputedStyle(document.documentElement).getPropertyValue('--c-primary').trim() || '#0f766e';
            const accent = getComputedStyle(document.documentElement).getPropertyValue('--c-accent').trim() || '#b45309';
            @isset($att_chart)
            erpChart(document.getElementById('attChart'), { type: 'bar', data: { labels: @js($att_chart['labels']), datasets: [
                { label: @js(__('Present')), data: @js($att_chart['present']), backgroundColor: primary, borderRadius: 4, stack: 'a' },
                { label: @js(__('Absent')), data: @js($att_chart['absent']), backgroundColor: '#dc2626', borderRadius: 4, stack: 'a' },
            ] }, options: { plugins: { legend: { position: 'bottom' } }, scales: { x: { stacked: true }, y: { stacked: true, beginAtZero: true } } } });
            erpChart(document.getElementById('deptChart'), { type: 'doughnut', data: { labels: @js($dept_chart['labels']), datasets: [{ data: @js($dept_chart['data']),
                backgroundColor: [primary, accent, '#0369a1', '#7c3aed', '#be185d', '#65a30d', '#ca8a04', '#475569', '#0891b2', '#ea580c'] }] }, options: { plugins: { legend: { position: 'bottom' } } } });
            @endisset
            @isset($line_chart)
            erpChart(document.getElementById('lineChart'), { type: 'bar', data: { labels: @js($line_chart['labels']), datasets: [
                { label: @js(__('Target')), data: @js($line_chart['target']), backgroundColor: accent + '55', borderColor: accent, borderWidth: 1, borderRadius: 4 },
                { label: @js(__('Output')), data: @js($line_chart['output']), backgroundColor: primary, borderRadius: 4 },
            ] }, options: { plugins: { legend: { position: 'bottom' } }, scales: { y: { beginAtZero: true } } } });
            erpChart(document.getElementById('outChart'), { type: 'line', data: { labels: @js($out_chart['labels']), datasets: [
                { label: @js(__('Output')), data: @js($out_chart['data']), borderColor: primary, backgroundColor: primary + '22', fill: true, tension: .3 },
            ] }, options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } } });
            @endisset
        });
    </script>
    @endpush
</x-app-layout>
