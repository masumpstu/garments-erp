<x-app-layout :title="__('OT Approvals')">
    <x-page-header :title="__('OT Approvals')" icon="check-circle" :subtitle="__('Pre-approve OT for a line, department or person. OT worked without approval, or above the approved hours, is still recorded in full but red-flagged.')"/>
    @if(can('attendance.create'))
    <form method="post" action="{{ route('ot-approvals.store') }}" class="card card-pad grid md:grid-cols-6 gap-3 mb-4">@csrf
        <x-field name="date" type="date" label="Date" :value="today()" required/>
        <x-field name="line_id" type="select" label="Line" :options="\App\Support\Options::lines()"/>
        <x-field name="department_id" type="select" label="Department" :options="\App\Support\Options::departments()"/>
        <x-field name="employee_id" type="select" label="Employee" :options="\App\Support\Options::employees()" searchable/>
        <x-field name="max_hours" type="number" step="0.25" label="Max OT hours" value="2" required/>
        <x-field name="reason" label="Reason" required/>
        <div class="md:col-span-6"><button class="btn-primary">{{ __('Request OT') }}</button></div>
    </form>
    @endif
    <div class="card">
        <div class="table-wrap"><table class="tbl">
            <thead><tr><th>{{ __('Date') }}</th><th>{{ __('For') }}</th><th>{{ __('Max OT hours') }}</th><th>{{ __('Reason') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
            <tbody>@forelse($rows as $a)
                <tr><td>{{ fdate($a->date) }}</td><td>{{ $a->employee?->label ?? $a->line?->name ?? $a->department?->label }}</td><td>{{ n($a->max_hours, 2) }}</td><td class="text-xs">{{ $a->reason }}</td><td><x-status :value="$a->status"/></td>
                    <td class="text-right whitespace-nowrap">@if($a->status === 'pending' && can('attendance.approve'))
                        <form method="post" action="{{ route('ot-approvals.decide', $a) }}" class="inline">@csrf<input type="hidden" name="status" value="approved"><button class="btn-primary btn-sm">{{ __('Approve') }}</button></form>
                        <form method="post" action="{{ route('ot-approvals.decide', $a) }}" class="inline">@csrf<input type="hidden" name="status" value="rejected"><button class="btn-light btn-sm">{{ __('Reject') }}</button></form>@endif
                        @if(can('attendance.delete'))<form method="post" action="{{ route('ot-approvals.destroy', $a) }}" class="inline" onsubmit="return confirm('{{ __('Delete this record?') }}')">@csrf @method('delete')<button class="btn-light btn-sm text-red-600"><x-icon name="trash" class="w-3.5 h-3.5"/></button></form>@endif</td></tr>
            @empty<tr><td colspan="6" class="text-center text-muted py-8">{{ __('No records found.') }}</td></tr>@endforelse</tbody>
        </table></div>
        <div class="p-3">{{ $rows->links() }}</div>
    </div>
</x-app-layout>
