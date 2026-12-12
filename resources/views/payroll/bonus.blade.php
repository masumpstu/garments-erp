<x-app-layout :title="__('Festival Bonus')">
    <x-page-header :title="__('Festival Bonus')" icon="award" :subtitle="__('Eid / Puja bonus as a % of basic or gross. People below the minimum service get none, or a pro-rata share if you tick it.')"/>
    @if(can('payroll.create'))
    <form method="post" action="{{ route('bonus.store') }}" class="card card-pad grid md:grid-cols-6 gap-3 mb-4 items-end">@csrf
        <x-field name="title" label="Title" required placeholder="Eid-ul-Fitr bonus" class="md:col-span-2"/>
        <x-field name="festival_date" type="date" label="Festival date" required/>
        <x-field name="basis" type="select" label="Basis" :options="['basic' => __('Basic'), 'gross' => __('Gross')]" :value="setting('festival_bonus_basis', 'basic')" :empty="false"/>
        <x-field name="percent" type="number" step="0.01" label="Percent" :value="setting('festival_bonus_percent', 100)" required/>
        <x-field name="min_service_months" type="number" label="Min. service (months)" :value="setting('festival_bonus_min_months', 12)" required/>
        <label class="inline-flex items-center gap-2 text-sm md:col-span-4"><input type="checkbox" name="prorate_below" value="1"> {{ __('Give a pro-rata share to people with less service') }}</label>
        <div class="md:col-span-2 text-right"><button class="btn-primary">{{ __('Prepare bonus list') }}</button></div>
    </form>
    @endif
    <div class="card"><div class="table-wrap"><table class="tbl">
        <thead><tr><th>{{ __('Title') }}</th><th>{{ __('Festival date') }}</th><th>{{ __('Rule') }}</th><th>{{ __('Employees') }}</th><th class="text-right">{{ __('Total') }}</th><th>{{ __('Status') }}</th></tr></thead>
        <tbody>@forelse($runs as $b)
            <tr><td><a class="text-primary font-medium" href="{{ route('bonus.show', $b) }}">{{ $b->title }}</a></td><td>{{ fdate($b->festival_date) }}</td><td>{{ n($b->percent) }}% {{ __($b->basis === 'gross' ? 'Gross' : 'Basic') }}, ≥ {{ n($b->min_service_months) }} {{ __('months') }}</td><td>{{ n($b->items_count) }}</td><td class="text-right">{{ money($b->total, 0) }}</td><td><x-status :value="$b->status"/></td></tr>
        @empty<tr><td colspan="6" class="text-center text-muted py-8">{{ __('No records found.') }}</td></tr>@endforelse</tbody>
    </table></div><div class="p-3">{{ $runs->links() }}</div></div>
</x-app-layout>
