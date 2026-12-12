<x-app-layout :title="__('Attendance Corrections')">
    <x-page-header :title="__('Attendance Corrections')" icon="edit" :subtitle="$pending ? __(':n waiting for approval', ['n' => n($pending)]) : null">
        @if(can('attendance.edit'))<a href="{{ route('attendance.corrections.create') }}" class="btn-primary"><x-icon name="plus" class="w-4 h-4"/>{{ __('Request correction') }}</a>@endif
    </x-page-header>
    <div class="card">
        <form class="p-3 border-b border-line"><select name="status" class="input w-auto" onchange="this.form.submit()"><option value="">{{ __('Status') }}: {{ __('All') }}</option>@foreach(['pending','approved','rejected'] as $s)<option value="{{ $s }}" @selected(request('status')==$s)>{{ label($s) }}</option>@endforeach</select></form>
        <div class="table-wrap"><table class="tbl">
            <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Employee') }}</th><th>{{ __('Before') }}</th><th>{{ __('Requested') }}</th><th>{{ __('Reason') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
            <tbody>@forelse($rows as $c)
                <tr><td class="whitespace-nowrap">{{ fdate($c->date) }}</td><td>{{ $c->employee?->label }} <span class="text-xs text-muted">{{ bn_digits($c->employee?->employee_code) }}</span></td>
                    <td class="text-xs">@if($c->old_values){{ ftime($c->old_values['in_time'] ?? null) }} – {{ ftime($c->old_values['out_time'] ?? null) }} · {{ label($c->old_values['status'] ?? '') }}@else — @endif</td>
                    <td class="text-xs">{{ ftime($c->new_in) }} – {{ ftime($c->new_out) }} @if($c->new_status)· {{ label($c->new_status) }}@endif</td>
                    <td class="text-xs max-w-xs">{{ $c->reason }}</td><td><x-status :value="$c->status"/></td>
                    <td class="text-right whitespace-nowrap">@if($c->status === 'pending' && can('attendance.approve'))
                        <form method="post" action="{{ route('attendance.corrections.decide', $c) }}" class="inline">@csrf<input type="hidden" name="status" value="approved"><button class="btn-primary btn-sm">{{ __('Approve') }}</button></form>
                        <form method="post" action="{{ route('attendance.corrections.decide', $c) }}" class="inline">@csrf<input type="hidden" name="status" value="rejected"><button class="btn-light btn-sm">{{ __('Reject') }}</button></form>@endif</td></tr>
            @empty<tr><td colspan="7" class="text-center text-muted py-8">{{ __('No records found.') }}</td></tr>@endforelse</tbody>
        </table></div>
        <div class="p-3">{{ $rows->links() }}</div>
    </div>
</x-app-layout>
