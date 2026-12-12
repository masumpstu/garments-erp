<x-app-layout :title="__('Roster')">
    <x-page-header :title="__('Roster')" icon="calendar" :subtitle="__('Shift for a line or for people over a period. Rotation switches between two shifts every N days (day/night rotation).')"/>
    @if(can('shifts.create'))
    <form method="post" action="{{ route('rosters.store') }}" x-data="{ target: 'line', rotate: false }" class="card card-pad grid md:grid-cols-4 gap-3 mb-4">@csrf
        <div><label class="label">{{ __('Assign to') }}</label><select name="target" x-model="target" class="input"><option value="line">{{ __('Line') }}</option><option value="employees">{{ __('Employees') }}</option></select></div>
        <div x-show="target === 'line'"><x-field name="line_id" type="select" label="Line" :options="\App\Support\Options::lines()"/></div>
        <div x-show="target === 'employees'" class="md:col-span-2"><x-field name="employee_ids" type="select" label="Employees" :options="\App\Support\Options::employees()" multiple/></div>
        <x-field name="shift_id" type="select" label="Shift" :options="\App\Support\Options::shifts()" required/>
        <x-field name="from_date" type="date" label="From" :value="today()" required/>
        <x-field name="to_date" type="date" label="To" :value="today()->addDays(29)" required/>
        <label class="inline-flex items-center gap-2 mt-6"><input type="checkbox" x-model="rotate"> {{ __('Rotate') }}</label>
        <div x-show="rotate"><x-field name="rotate_shift_id" type="select" label="Rotate with shift" :options="\App\Support\Options::shifts()"/></div>
        <div x-show="rotate"><x-field name="rotate_days" type="number" label="Switch every (days)" value="7"/></div>
        <x-field name="note" label="Note"/>
        <div class="md:col-span-4"><button class="btn-primary">{{ __('Save') }}</button></div>
    </form>
    @endif
    <div class="card"><div class="table-wrap"><table class="tbl">
        <thead><tr><th>{{ __('For') }}</th><th>{{ __('Shift') }}</th><th>{{ __('From') }}</th><th>{{ __('To') }}</th><th>{{ __('Note') }}</th><th></th></tr></thead>
        <tbody>@forelse($rows as $x)
            <tr><td>{{ $x->employee?->label ?? $x->line?->name }}</td><td>{{ $x->shift?->name }}</td><td>{{ fdate($x->from_date) }}</td><td>{{ fdate($x->to_date) }}</td><td class="text-xs">{{ $x->note }}</td>
                <td class="text-right">@if(can('shifts.delete'))<form method="post" action="{{ route('rosters.destroy', $x) }}" onsubmit="return confirm('{{ __('Delete this record?') }}')">@csrf @method('delete')<button class="btn-light btn-sm text-red-600"><x-icon name="trash" class="w-3.5 h-3.5"/></button></form>@endif</td></tr>
        @empty<tr><td colspan="6" class="text-center text-muted py-8">{{ __('No records found.') }}</td></tr>@endforelse</tbody>
    </table></div><div class="p-3">{{ $rows->links() }}</div></div>
</x-app-layout>
