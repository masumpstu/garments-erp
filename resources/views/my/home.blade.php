<x-app-layout :title="__('My Portal')">
    @if(! $e)
        <x-page-header :title="__('My Portal')" icon="user"/>
        <div class="card p-6 text-center text-muted">{{ __('Your login is not linked to an employee record yet. Please ask HR to link it.') }}</div>
    @else
    <x-page-header :title="__('Hello, :name', ['name' => localized_name($e)])" icon="user" :subtitle="$e->employee_code.' · '.($e->designation ? localized_name($e->designation) : '').($e->line ? ' · '.localized_name($e->line) : '')">
        <form method="get"><input type="month" name="month" value="{{ $month->format('Y-m') }}" class="input" onchange="this.form.submit()"></form>
    </x-page-header>

    <div class="grid grid-cols-2 sm:grid-cols-5 gap-3 mb-4">
        <x-stat :label="__('Present')" :value="n($sum['present'])" icon="check-circle"/>
        <x-stat :label="__('Late')" :value="n($sum['late'])" icon="clock" :tone="$sum['late'] ? 'accent' : 'primary'"/>
        <x-stat :label="__('Absent')" :value="n($sum['absent'])" icon="x-circle" :tone="$sum['absent'] ? 'red' : 'primary'"/>
        <x-stat :label="__('Leave')" :value="n($sum['leave'])" icon="calendar"/>
        <x-stat :label="__('OT hours')" :value="n($sum['ot'])" icon="clock"/>
    </div>

    <div class="grid lg:grid-cols-3 gap-4 mb-4">
        <div class="card p-4 flex gap-4 items-start">
            @if($e->photoUrl())<img src="{{ $e->photoUrl() }}" class="w-20 h-24 object-cover rounded border border-line">@else<div class="w-20 h-24 rounded bg-black/5 dark:bg-white/10 grid place-items-center"><x-icon name="user" class="w-8 h-8 text-muted"/></div>@endif
            <dl class="text-sm space-y-1">
                <div><dt class="inline text-muted">{{ __('Department') }}:</dt> <dd class="inline">{{ $e->department ? localized_name($e->department) : '—' }}</dd></div>
                <div><dt class="inline text-muted">{{ __('Grade') }}:</dt> <dd class="inline">{{ $e->wageGrade ? localized_name($e->wageGrade) : '—' }}</dd></div>
                <div><dt class="inline text-muted">{{ __('Joining date') }}:</dt> <dd class="inline">{{ fdate($e->joining_date) }}</dd></div>
                <div><dt class="inline text-muted">{{ __('Gross salary') }}:</dt> <dd class="inline font-medium">{{ $salary ? money($salary->gross) : '—' }}</dd></div>
                <div><dt class="inline text-muted">{{ __('Payment') }}:</dt> <dd class="inline">{{ label($e->payment_method ?? 'cash') }}</dd></div>
            </dl>
        </div>
        <div class="card lg:col-span-2">
            <div class="p-3 border-b border-line font-semibold">{{ __('My payslips') }}</div>
            <div class="table-wrap"><table class="tbl">
                <thead><tr><th>{{ __('Month') }}</th><th class="text-right">{{ __('Gross earning') }}</th><th class="text-right">{{ __('OT') }}</th><th class="text-right">{{ __('Deduction') }}</th><th class="text-right">{{ __('Net pay') }}</th><th></th></tr></thead>
                <tbody>@forelse($slips as $s)<tr><td>{{ fmonth($s->run->month) }}</td><td class="text-right">{{ money($s->gross_earning) }}</td><td class="text-right">{{ money($s->ot_amount) }}</td><td class="text-right">{{ money($s->total_deduction) }}</td><td class="text-right font-semibold">{{ money($s->net_pay) }}</td>
                    <td><a target="_blank" class="btn-light btn-sm" href="{{ route('my.payslip', $s->id) }}"><x-icon name="download" class="w-4 h-4"/>{{ __('Payslip') }}</a></td></tr>
                @empty<tr><td colspan="6" class="text-center text-muted py-6">{{ __('No approved payslip yet.') }}</td></tr>@endforelse</tbody>
            </table></div>
        </div>
    </div>

    <div class="grid lg:grid-cols-3 gap-4 mb-4">
        <div class="card p-4" x-data="{open: {{ $errors->any() ? 'true' : 'false' }}}">
            <div class="flex justify-between items-center mb-2"><div class="font-semibold">{{ __('Leave balance') }}</div><button type="button" class="btn-primary btn-sm" @click="open=!open"><x-icon name="plus" class="w-4 h-4"/>{{ __('Apply for leave') }}</button></div>
            <table class="tbl"><thead><tr><th>{{ __('Leave') }}</th><th class="text-right">{{ __('Entitled') }}</th><th class="text-right">{{ __('Used') }}</th><th class="text-right">{{ __('Left') }}</th></tr></thead>
                <tbody>@foreach($balances as $b)<tr><td>{{ localized_name($b['type']) }}</td><td class="text-right">{{ n($b['entitled']) }}</td><td class="text-right">{{ n($b['used']) }}</td><td class="text-right font-semibold">{{ n($b['balance']) }}</td></tr>@endforeach</tbody></table>
            <form x-show="open" x-cloak method="post" action="{{ route('my.leave') }}" enctype="multipart/form-data" class="mt-3 space-y-2">@csrf
                <x-field name="leave_type_id" label="Leave type" type="select" :options="$balances->mapWithKeys(fn ($b) => [$b['type']->id => localized_name($b['type'])])->all()" required/>
                <div class="grid grid-cols-2 gap-2"><x-field name="from_date" label="From" type="date" required/><x-field name="to_date" label="To" type="date" required/></div>
                <x-field name="reason" label="Reason" type="textarea"/>
                <x-field name="document" label="Document (optional)" type="file"/>
                <button class="btn-primary w-full">{{ __('Send application') }}</button>
            </form>
        </div>
        <div class="card lg:col-span-2">
            <div class="p-3 border-b border-line font-semibold">{{ __('My leave applications') }}</div>
            <div class="table-wrap"><table class="tbl">
                <thead><tr><th>{{ __('Leave') }}</th><th>{{ __('From') }}</th><th>{{ __('To') }}</th><th class="text-right">{{ __('Days') }}</th><th>{{ __('Status') }}</th></tr></thead>
                <tbody>@forelse($leaves as $l)<tr><td>{{ $l->leaveType ? localized_name($l->leaveType) : '—' }}</td><td>{{ fdate($l->from_date) }}</td><td>{{ fdate($l->to_date) }}</td><td class="text-right">{{ n($l->days) }}</td><td><x-status :value="$l->status"/></td></tr>
                @empty<tr><td colspan="5" class="text-center text-muted py-6">{{ __('No leave applications yet.') }}</td></tr>@endforelse</tbody>
            </table></div>
        </div>
    </div>

    <div class="card">
        <div class="p-3 border-b border-line font-semibold">{{ __('My attendance') }} · {{ fmonth($month) }}</div>
        <div class="table-wrap"><table class="tbl">
            <thead><tr><th>{{ __('Date') }}</th><th>{{ __('In') }}</th><th>{{ __('Out') }}</th><th>{{ __('Status') }}</th><th class="text-right">{{ __('Late (min)') }}</th><th class="text-right">{{ __('OT hours') }}</th></tr></thead>
            <tbody>@forelse($days as $d)<tr><td>{{ fdate($d->date) }}</td><td>{{ $d->in_time ? bn_digits(\Carbon\Carbon::parse($d->in_time)->format('h:i A')) : '—' }}</td><td>{{ $d->out_time ? bn_digits(\Carbon\Carbon::parse($d->out_time)->format('h:i A')) : '—' }}</td>
                <td><x-status :value="$d->status"/></td><td class="text-right">{{ $d->late_minutes ? n($d->late_minutes) : '' }}</td><td class="text-right">{{ $d->ot_minutes ? n(round($d->ot_minutes / 60, 2)) : '' }}</td></tr>
            @empty<tr><td colspan="6" class="text-center text-muted py-6">{{ __('No attendance for this month yet.') }}</td></tr>@endforelse</tbody>
        </table></div>
    </div>
    @endif
</x-app-layout>
