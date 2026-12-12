<x-app-layout :title="__('Payroll').' '.fmonth($run->month)">
    <x-page-header :title="__('Payroll').' — '.fmonth($run->month)" icon="wallet" :subtitle="($run->unit?->label ?? __('All units')).' · '.label($run->status)">
        @if($run->status === 'draft' && can('payroll.edit'))
            <form method="post" action="{{ route('payroll.recalc', $run) }}">@csrf<button class="btn-light"><x-icon name="refresh" class="w-4 h-4"/>{{ __('Recalculate') }}</button></form>
            <form method="post" action="{{ route('payroll.transition', [$run, 'review']) }}">@csrf<button class="btn-primary">{{ __('Send for review') }}</button></form>
        @endif
        @if($run->status === 'review' && can('payroll.approve'))
            <form method="post" action="{{ route('payroll.transition', [$run, 'draft']) }}">@csrf<button class="btn-light">{{ __('Send back to draft') }}</button></form>
            <form method="post" action="{{ route('payroll.transition', [$run, 'approved']) }}">@csrf<button class="btn-primary"><x-icon name="check" class="w-4 h-4"/>{{ __('Approve') }}</button></form>
        @endif
        @if($run->status === 'approved')
            @if(can('payroll.approve'))<form method="post" action="{{ route('payroll.transition', [$run, 'draft']) }}">@csrf<button class="btn-light">{{ __('Send back to draft') }}</button></form>@endif
            @if(can('payroll.lock'))<form method="post" action="{{ route('payroll.transition', [$run, 'locked']) }}" onsubmit="return confirm('{{ __('After locking, this month cannot be changed. Continue?') }}')">@csrf<button class="btn-primary"><x-icon name="lock" class="w-4 h-4"/>{{ __('Lock') }}</button></form>@endif
        @endif
        @if(in_array($run->status, ['draft','processing']) && can('payroll.delete'))
            <form method="post" action="{{ route('payroll.destroy', $run) }}" onsubmit="return confirm('{{ __('Delete this record?') }}')">@csrf @method('delete')<button class="btn-light text-red-600"><x-icon name="trash" class="w-4 h-4"/></button></form>
        @endif
    </x-page-header>

    @if($run->status === 'processing')
        <div class="card card-pad mb-4" x-data="{ p: {{ (int) $run->processed_count }}, t: {{ max(1, (int) $run->employees_count) }} }" x-init="setInterval(async () => { const r = await (await fetch('{{ route('payroll.progress', $run) }}')).json(); p = r.processed_count; t = Math.max(1, r.employees_count); if (r.status !== 'processing') location.reload(); }, 4000)">
            <div class="text-sm mb-2">{{ __('Calculating in the background…') }} <span x-text="p"></span>/<span x-text="t"></span></div>
            <div class="h-2 rounded bg-subtle overflow-hidden"><div class="h-2 bg-primary transition-all" :style="'width:' + Math.round(p / t * 100) + '%'"></div></div>
        </div>
    @endif

    <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-6 gap-3 mb-4">
        <x-stat :label="__('Employees')" :value="n($totals->c)" icon="users"/>
        <x-stat :label="__('Total earning')" :value="money($totals->g, 0)" icon="banknote"/>
        <x-stat :label="__('OT')" :value="money($totals->ot, 0)" icon="clock" tone="accent" :hint="n($totals->oth, 1).' '.__('hours')"/>
        <x-stat :label="__('Deduction')" :value="money($totals->d, 0)" icon="x-circle" tone="red"/>
        <x-stat :label="__('Net pay')" :value="money($totals->n, 0)" icon="wallet"/>
        <x-stat :label="__('Min. wage top-up')" :value="money($totals->t, 0)" icon="shield" :hint="__('Attendance bonus').': '.money($totals->ab, 0)"/>
    </div>

    @if($warnings['missing'] || $warnings['no_salary'] || $warnings['ot_flags'])
    <div class="card card-pad mb-4 border-amber-300 bg-amber-50 dark:bg-amber-950/30 text-sm space-y-1">
        @if($warnings['missing'])<div>⚠ {{ __(':n people have days without any attendance record; those days are counted as absent. Process attendance first if this is not intended.', ['n' => n($warnings['missing'])]) }}</div>@endif
        @if($warnings['no_salary'])<div>⚠ {{ __(':n people have no salary structure.', ['n' => n($warnings['no_salary'])]) }}</div>@endif
        @if($warnings['ot_flags'])<div>⚑ {{ __(':n OT days carry a red flag (over limit or without pre-approval). The OT is paid as recorded; review the OT log.', ['n' => n($warnings['ot_flags'])]) }} <a class="text-primary" href="{{ route('attendance.report', ['ot', 'from' => $run->month->toDateString(), 'to' => $run->month->copy()->endOfMonth()->toDateString(), 'flagged' => 1]) }}">{{ __('OT log') }}</a></div>@endif
    </div>
    @endif

    <div class="card">
        <form class="p-3 flex flex-wrap gap-2 border-b border-line">
            @include('hr.partials.emp-filters')
            <select name="employee_type" class="input w-auto" onchange="this.form.submit()"><option value="">{{ __('Type') }}: {{ __('All') }}</option><option value="worker" @selected(request('employee_type')=='worker')>{{ __('Worker') }}</option><option value="staff" @selected(request('employee_type')=='staff')>{{ __('Staff') }}</option></select>
            <select name="payment_method" class="input w-auto" onchange="this.form.submit()"><option value="">{{ __('Payment') }}: {{ __('All') }}</option>@foreach(['cash','bank','bkash','nagad','rocket'] as $p)<option value="{{ $p }}" @selected(request('payment_method')==$p)>{{ label($p) }}</option>@endforeach</select>
            <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('Search name / ID') }}" class="input w-auto">
            <div class="flex-1"></div>
            <div x-data="{ o: false }" class="relative">
                <button type="button" @click="o = !o" class="btn-primary"><x-icon name="printer" class="w-4 h-4"/>{{ __('Print / export') }} <x-icon name="chevron-down" class="w-3.5 h-3.5"/></button>
                <div x-show="o" x-cloak @click.outside="o = false" class="absolute right-0 mt-1 z-20 w-64 card p-1 text-sm">
                    <a class="block px-3 py-2 rounded hover:bg-subtle" target="_blank" href="{{ route('payroll.payslips', [$run] + request()->query()) }}">{{ __('Payslips (PDF)') }}</a>
                    <a class="block px-3 py-2 rounded hover:bg-subtle" target="_blank" href="{{ route('payroll.sheet', [$run, 'group' => 'line'] + request()->query()) }}">{{ __('Salary sheet by line (PDF)') }}</a>
                    <a class="block px-3 py-2 rounded hover:bg-subtle" target="_blank" href="{{ route('payroll.sheet', [$run, 'group' => 'section'] + request()->query()) }}">{{ __('Salary sheet by section (PDF)') }}</a>
                    <a class="block px-3 py-2 rounded hover:bg-subtle" href="{{ route('payroll.sheet', [$run, 'format' => 'xlsx'] + request()->query()) }}">{{ __('Salary sheet (Excel)') }}</a>
                    <a class="block px-3 py-2 rounded hover:bg-subtle" target="_blank" href="{{ route('payroll.cash', [$run] + request()->query()) }}">{{ __('Cash signature sheet (PDF)') }}</a>
                    <div class="border-t border-line my-1"></div>
                    @foreach(['bank' => 'Bank advice', 'bkash' => 'bKash advice', 'nagad' => 'Nagad advice', 'rocket' => 'Rocket advice'] as $m => $l)
                        <a class="block px-3 py-2 rounded hover:bg-subtle" href="{{ route('payroll.advice', [$run, $m]) }}">{{ __($l) }} (Excel)</a>
                    @endforeach
                </div>
            </div>
        </form>
        <div class="table-wrap"><table class="tbl">
            <thead><tr><th>{{ __('ID') }}</th><th>{{ __('Name') }}</th><th class="text-right">{{ __('Gross') }}</th><th class="text-right">{{ __('Days') }}</th><th class="text-right">{{ __('Absent') }}</th><th class="text-right">{{ __('OT hours') }}</th><th class="text-right">{{ __('OT amount') }}</th><th class="text-right">{{ __('Bonus/allowance') }}</th><th class="text-right">{{ __('Earning') }}</th><th class="text-right">{{ __('Deduction') }}</th><th class="text-right">{{ __('Net pay') }}</th><th></th></tr></thead>
            <tbody>@forelse($items as $i)
                <tr x-data="{ o: false }">
                    <td>{{ bn_digits($i->employee?->employee_code) }}</td>
                    <td><button type="button" class="text-left text-primary" @click="o = !o">{{ $i->employee?->label }}</button><div class="text-xs text-muted">{{ $i->employee?->designation?->label }} · {{ $i->employee?->line?->name }}@if(($i->breakdown['salary_type'] ?? '') === 'piece') · <span class="badge badge-amber">{{ __('Piece rate') }}</span>@endif</div>
                        <div x-show="o" x-cloak class="text-xs mt-2 space-y-0.5 bg-surface-2 rounded p-2">
                            <div>{{ __('Basic') }} {{ money($i->basic) }} · {{ __('OT rate') }} {{ money($i->ot_rate) }} = {{ __('Basic') }} ÷ {{ n(setting('ot_divisor')) }} × {{ n(setting('ot_multiplier')) }}</div>
                            <div>{{ __('Present') }} {{ n($i->present_days) }} · {{ __('Leave') }} {{ n($i->leave_days) }} · {{ __('Late') }} {{ n($i->late_days) }} · {{ __('Night') }} {{ n($i->night_days) }}@if($i->breakdown['missing_days'] ?? 0) · <span class="text-red-600">{{ __('No record') }} {{ n($i->breakdown['missing_days']) }}</span>@endif</div>
                            @if($i->piece_earning || $i->topup)<div>{{ __('Piece earning') }} {{ money($i->piece_earning) }} · {{ __('Minimum for the days') }} {{ money($i->breakdown['min_wage_for_days'] ?? 0) }} · {{ __('Top-up') }} {{ money($i->topup) }}</div>@endif
                            <div>{{ __('Absent') }} {{ money($i->absent_deduction) }} · {{ __('Advance') }} {{ money($i->advance_deduction) }} · {{ __('Stamp') }} {{ money($i->stamp) }} · {{ __('Tax') }} {{ money($i->tax) }} · {{ __('Other') }} {{ money($i->other_deduction) }}</div>
                            @if($i->breakdown['ot_flag_days'] ?? 0)<div class="text-red-600">⚑ {{ __(':n OT days red-flagged', ['n' => n($i->breakdown['ot_flag_days'])]) }}</div>@endif
                        </div>
                    </td>
                    <td class="text-right">{{ money($i->gross, 0) }}</td><td class="text-right">{{ n($i->payable_days) }}</td><td class="text-right">{{ $i->absent_days ? n($i->absent_days) : '' }}</td>
                    <td class="text-right">{{ n($i->ot_hours, 2) }}</td><td class="text-right">{{ money($i->ot_amount, 0) }}</td>
                    <td class="text-right">{{ money($i->attendance_bonus + $i->night_allowance + $i->tiffin + $i->holiday_pay + $i->incentive + $i->other_earning + $i->topup, 0) }}</td>
                    <td class="text-right">{{ money($i->gross_earning, 0) }}</td><td class="text-right">{{ money($i->total_deduction, 0) }}</td><td class="text-right font-semibold">{{ money($i->net_pay, 0) }}</td>
                    <td class="text-right"><a target="_blank" class="btn-light btn-sm" href="{{ route('payroll.payslips', [$run, 'employee_id' => $i->employee_id]) }}" title="{{ __('Payslip') }}"><x-icon name="file" class="w-3.5 h-3.5"/></a></td>
                </tr>
            @empty<tr><td colspan="12" class="text-center text-muted py-8">{{ __('No records found.') }}</td></tr>@endforelse</tbody>
        </table></div>
        <div class="p-3">{{ $items->links() }}</div>
    </div>
</x-app-layout>
