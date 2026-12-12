<x-app-layout :title="__('Payroll Runs')">
    <x-page-header :title="__('Payroll Runs')" icon="wallet" :subtitle="__('Draft → Review → Approved → Locked. A locked month cannot be changed.')"/>
    @if(can('payroll.create'))
    <form method="post" action="{{ route('payroll.store') }}" class="card card-pad grid md:grid-cols-5 gap-3 mb-4 items-end">@csrf
        <x-field name="month" type="month" label="Month" :value="now()->subMonthNoOverflow()->format('Y-m')" required/>
        <x-field name="factory_id" type="select" label="Factory" :options="\App\Support\Options::factories()"/>
        <x-field name="unit_id" type="select" label="Unit" :options="\App\Support\Options::units()"/>
        <x-field name="notes" label="Note"/>
        <div><button class="btn-primary w-full"><x-icon name="play" class="w-4 h-4"/>{{ __('Create & calculate') }}</button></div>
    </form>
    @endif
    <div class="card"><div class="table-wrap"><table class="tbl">
        <thead><tr><th>{{ __('Month') }}</th><th>{{ __('Unit') }}</th><th>{{ __('Employees') }}</th><th class="text-right">{{ __('Total earning') }}</th><th class="text-right">{{ __('OT amount') }}</th><th class="text-right">{{ __('Deduction') }}</th><th class="text-right">{{ __('Net pay') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
        <tbody>@forelse($runs as $r)
            <tr><td class="font-medium"><a class="text-primary" href="{{ route('payroll.show', $r) }}">{{ fmonth($r->month) }}</a></td><td>{{ $r->unit?->label ?? $r->factory?->label ?? __('All') }}</td><td>{{ n($r->employees_count) }}</td>
                <td class="text-right">{{ money($r->total_gross, 0) }}</td><td class="text-right">{{ money($r->total_ot, 0) }}</td><td class="text-right">{{ money($r->total_deduction, 0) }}</td><td class="text-right font-semibold">{{ money($r->total_net, 0) }}</td>
                <td><x-status :value="$r->status"/></td><td class="text-right"><a href="{{ route('payroll.show', $r) }}" class="btn-light btn-sm">{{ __('Open') }}</a></td></tr>
        @empty<tr><td colspan="9" class="text-center text-muted py-8">{{ __('No payroll yet. Choose a month above.') }}</td></tr>@endforelse</tbody>
    </table></div><div class="p-3">{{ $runs->links() }}</div></div>
</x-app-layout>
