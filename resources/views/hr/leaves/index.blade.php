<x-app-layout :title="__('Leave Applications')">
    <x-page-header :title="__('Leave Applications')" icon="calendar" :subtitle="$pending ? __(':n waiting for approval', ['n' => n($pending)]) : null">
        <a href="{{ route('leaves.balances') }}" class="btn-light">{{ __('Leave Balance') }}</a>
        @if(can('leave.create'))<a href="{{ route('leaves.create') }}" class="btn-primary"><x-icon name="plus" class="w-4 h-4"/>{{ __('New application') }}</a>@endif
    </x-page-header>
    <div class="card">
        <form class="p-3 flex flex-wrap gap-2 border-b border-line">
            <select name="status" class="input w-auto" onchange="this.form.submit()"><option value="">{{ __('Status') }}: {{ __('All') }}</option>@foreach(['pending','approved','rejected'] as $s)<option value="{{ $s }}" @selected(request('status')==$s)>{{ label($s) }}</option>@endforeach</select>
            <select name="leave_type_id" class="input w-auto" onchange="this.form.submit()"><option value="">{{ __('Leave type') }}: {{ __('All') }}</option>@foreach(\App\Support\Options::leaveTypes() as $k => $v)<option value="{{ $k }}" @selected(request('leave_type_id')==$k)>{{ $v }}</option>@endforeach</select>
            <input type="month" name="month" value="{{ request('month') }}" class="input w-auto" onchange="this.form.submit()">
        </form>
        <div class="table-wrap"><table class="tbl">
            <thead><tr><th>{{ __('Employee') }}</th><th>{{ __('Leave type') }}</th><th>{{ __('From') }} – {{ __('To') }}</th><th>{{ __('Days') }}</th><th>{{ __('Reason') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
            <tbody>@forelse($rows as $l)
                <tr><td><a class="text-primary" href="{{ route('employees.show', $l->employee_id) }}">{{ $l->employee?->label }}</a></td><td>{{ $l->leaveType?->label }}</td>
                    <td class="whitespace-nowrap">{{ fdate($l->from_date, null, false) }} – {{ fdate($l->to_date, null, false) }}</td><td>{{ n($l->days) }}</td>
                    <td class="text-xs">{{ \Str::limit($l->reason, 60) }} @if($l->document)<a target="_blank" class="text-primary" href="{{ asset('storage/'.$l->document) }}">{{ __('Document') }}</a>@endif</td>
                    <td><x-status :value="$l->status"/></td>
                    <td class="text-right whitespace-nowrap">
                        @if($l->status === 'pending' && can('leave.approve'))
                            <form method="post" action="{{ route('leaves.decide', $l) }}" class="inline">@csrf<input type="hidden" name="status" value="approved"><button class="btn-primary btn-sm">{{ __('Approve') }}</button></form>
                            <form method="post" action="{{ route('leaves.decide', $l) }}" class="inline">@csrf<input type="hidden" name="status" value="rejected"><button class="btn-light btn-sm">{{ __('Reject') }}</button></form>
                        @endif
                        @if(can('leave.delete'))<form method="post" action="{{ route('leaves.destroy', $l) }}" class="inline" onsubmit="return confirm('{{ __('Delete this record?') }}')">@csrf @method('delete')<button class="btn-light btn-sm text-red-600"><x-icon name="trash" class="w-3.5 h-3.5"/></button></form>@endif
                    </td></tr>
            @empty<tr><td colspan="7" class="text-center text-muted py-8">{{ __('No records found.') }}</td></tr>@endforelse</tbody>
        </table></div>
        <div class="p-3">{{ $rows->links() }}</div>
    </div>
</x-app-layout>
