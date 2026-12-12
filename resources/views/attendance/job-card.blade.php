<x-app-layout :title="__('Job card')">
    <x-page-header :title="__('Job card')" icon="id" :subtitle="fmonth($month)">
        @if($employee)<button onclick="window.print()" class="btn-primary"><x-icon name="printer" class="w-4 h-4"/>{{ __('Print') }}</button>@endif
    </x-page-header>
    <form class="card card-pad flex flex-wrap gap-3 items-end mb-4 no-print">
        <x-field class="min-w-72" name="employee_id" type="select" label="Employee" :options="\App\Support\Options::employees(false)" :value="$employee?->id" searchable required/>
        <x-field name="month" type="month" label="Month" :value="$month->format('Y-m')"/>
        <button class="btn-light">{{ __('Show') }}</button>
    </form>
    @if($employee)
    <div class="card card-pad">
        <x-print-head :title="__('Job card')" :sub="fmonth($month)"/>
        <div class="grid sm:grid-cols-4 gap-2 text-sm mb-3">
            <div><span class="text-muted">{{ __('Name') }}:</span> {{ $employee->label }}</div>
            <div><span class="text-muted">{{ __('ID') }}:</span> {{ bn_digits($employee->employee_code) }}</div>
            <div><span class="text-muted">{{ __('Designation') }}:</span> {{ $employee->designation?->label }}</div>
            <div><span class="text-muted">{{ __('Line') }}:</span> {{ $employee->line?->name }} / {{ $employee->department?->label }}</div>
        </div>
        <div class="table-wrap"><table class="tbl tbl-print">
            <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Day') }}</th><th>{{ __('In') }}</th><th>{{ __('Out') }}</th><th>{{ __('Status') }}</th><th>{{ __('Late') }}</th><th>{{ __('Worked') }}</th><th>{{ __('OT') }}</th><th>{{ __('Remarks') }}</th></tr></thead>
            <tbody>
            @for($d = $month->copy(); $d->lte($month->copy()->endOfMonth()); $d->addDay())
                @php $a = $days[$d->toDateString()] ?? null; @endphp
                <tr class="{{ $a?->ot_flag ? 'bg-red-50 dark:bg-red-950/30' : '' }}"><td>{{ fdate($d, 'd/m') }}</td><td>{{ __($d->format('D')) }}</td><td>{{ ftime($a?->in_time) }}</td><td>{{ ftime($a?->out_time) }}</td>
                    <td>{{ $a ? label($a->status) : '' }}</td><td>{{ $a?->late_minutes ? n($a->late_minutes) : '' }}</td><td>{{ $a?->worked_minutes ? hm($a->worked_minutes) : '' }}</td><td>{{ $a?->ot_minutes ? hm($a->ot_minutes) : '' }}</td><td class="text-xs">{{ $a?->ot_flag ? '⚑ '.$a->ot_flag_reason : '' }} {{ $a?->manual ? __('Corrected') : '' }}</td></tr>
            @endfor
            </tbody>
            <tfoot><tr class="font-semibold"><td colspan="4">{{ __('Total') }}</td>
                <td>{{ __('Present') }} {{ n($days->whereIn('status', \App\Services\AttendanceService::WORKED)->count()) }} · {{ __('Absent') }} {{ n($days->where('status', 'absent')->count()) }} · {{ __('Leave') }} {{ n($days->where('status', 'leave')->count()) }}</td>
                <td>{{ n($days->where('late_minutes', '>', 0)->count()) }}</td><td>{{ hm((int) $days->sum('worked_minutes')) }}</td><td>{{ hm((int) $days->sum('ot_minutes')) }}</td><td></td></tr></tfoot>
        </table></div>
    </div>
    @endif
</x-app-layout>
