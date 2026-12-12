<x-app-layout :title="__('Earned Leave Encashment')">
    <x-page-header :title="__('Earned Leave Encashment')" icon="banknote"/>
    @if(can('leave.create'))
    <form method="post" action="{{ route('leaves.encashments.generate') }}" class="card p-4 mb-5 grid sm:grid-cols-5 gap-3 items-end">@csrf
        <x-field name="year" type="number" :label="__('Year')" :value="now()->year" required/>
        <x-field name="min_days" type="number" :label="__('Minimum EL balance (days)')" value="10" required/>
        <x-field name="pct" type="number" :label="__('Encash % of balance')" value="50" required/>
        <x-field name="pay_month" type="month" :label="__('Pay with salary of')" :value="now()->format('Y-m')" required/>
        <button class="btn-primary">{{ __('Generate') }}</button>
    </form>
    @endif
    <form method="post" action="{{ route('leaves.encashments.decide') }}" class="card">@csrf
        <div class="table-wrap"><table class="tbl">
            <thead><tr><th></th><th>{{ __('Employee') }}</th><th>{{ __('Year') }}</th><th>{{ __('Days') }}</th><th>{{ __('Rate/day') }}</th><th>{{ __('Amount') }}</th><th>{{ __('Pay month') }}</th><th>{{ __('Status') }}</th></tr></thead>
            <tbody>@forelse($rows as $x)<tr><td>@if($x->status==='pending')<input type="checkbox" name="ids[]" value="{{ $x->id }}" class="rounded">@endif</td><td>{{ $x->employee?->label }}</td><td>{{ n($x->year) }}</td><td>{{ n($x->days) }}</td><td>{{ money($x->rate) }}</td><td class="font-medium">{{ money($x->amount) }}</td><td>{{ fmonth($x->pay_month) }}</td><td><x-status :value="$x->status"/></td></tr>
            @empty<tr><td colspan="8" class="text-center text-muted py-8">{{ __('No records found.') }}</td></tr>@endforelse</tbody>
        </table></div>
        @if(can('leave.approve'))<div class="p-3 flex gap-2 border-t border-line"><button name="status" value="approved" class="btn-primary btn-sm">{{ __('Approve selected') }}</button><button name="status" value="rejected" class="btn-light btn-sm">{{ __('Reject selected') }}</button></div>@endif
        <div class="p-3">{{ $rows->links() }}</div>
    </form>
</x-app-layout>
