<x-app-layout :title="__('Annual Increment')">
    <x-page-header :title="__('Annual Increment')" icon="chart" :subtitle="__('Yearly increment as a % of basic. House rent keeps its % of basic; other allowances stay the same. Approving writes new salary rows from the effective month.')"/>
    @if(can('payroll.create'))
    <form method="post" action="{{ route('increments.store') }}" class="card card-pad grid md:grid-cols-5 gap-3 mb-4 items-end">@csrf
        <x-field name="effective_from" type="month" label="Effective month" required :value="today()->addMonthNoOverflow()->format('Y-m')"/>
        <x-field name="percent" type="number" step="0.01" label="% of basic" :value="setting('annual_increment_percent', 5)" required/>
        <x-field name="min_service_months" type="number" label="Min. service (months)" value="12" required/>
        <x-field name="applies_to" type="select" label="Applies to" :options="['worker' => label('worker'), 'staff' => label('staff'), 'all' => __('All')]" :empty="false"/>
        <div><button class="btn-primary w-full">{{ __('Prepare list') }}</button></div>
    </form>
    @endif
    <div class="card"><div class="table-wrap"><table class="tbl">
        <thead><tr><th>{{ __('Effective month') }}</th><th>{{ __('Rule') }}</th><th>{{ __('Employees') }}</th><th class="text-right">{{ __('Monthly cost increase') }}</th><th>{{ __('Status') }}</th></tr></thead>
        <tbody>@forelse($runs as $x)
            <tr><td><a class="text-primary font-medium" href="{{ route('increments.show', $x) }}">{{ fmonth($x->effective_from) }}</a></td><td>{{ n($x->percent) }}% {{ __('of basic') }} · {{ label($x->applies_to) }} · ≥ {{ n($x->min_service_months) }} {{ __('months') }}</td><td>{{ n($x->items_count) }}</td><td class="text-right">{{ money(($x->new_total ?? 0) - ($x->old_total ?? 0), 0) }}</td><td><x-status :value="$x->status"/></td></tr>
        @empty<tr><td colspan="5" class="text-center text-muted py-8">{{ __('No records found.') }}</td></tr>@endforelse</tbody>
    </table></div><div class="p-3">{{ $runs->links() }}</div></div>
</x-app-layout>
