<x-app-layout :title="__('Daily Attendance')">
    <x-page-header :title="__('Daily Attendance')" icon="clock" :subtitle="fdate($date, null, true)">
        <a href="{{ request()->fullUrlWithQuery(['export' => 'xlsx']) }}" class="btn-light"><x-icon name="download" class="w-4 h-4"/>Excel</a>
        @if(can('attendance.create'))<a href="{{ route('attendance.import') }}" class="btn-light"><x-icon name="upload" class="w-4 h-4"/>{{ __('Import') }}</a>@endif
        @if(can('attendance.edit'))<a href="{{ route('attendance.corrections.create') }}" class="btn-primary"><x-icon name="edit" class="w-4 h-4"/>{{ __('Request correction') }}</a>@endif
    </x-page-header>

    @php $worked = collect(\App\Services\AttendanceService::WORKED)->sum(fn($s) => $summary[$s] ?? 0); $total = $summary->sum(); @endphp
    <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-6 gap-3 mb-4">
        <x-stat :label="__('Manpower')" :value="n($total)" icon="users"/>
        <x-stat :label="__('Present')" :value="n($worked)" icon="check-circle" :hint="$total ? n(round($worked / $total * 100, 1), 1).'%' : null" :href="request()->fullUrlWithQuery(['status' => 'present'])"/>
        <x-stat :label="__('Late')" :value="n($summary['late'] ?? 0)" icon="clock" tone="accent" :href="request()->fullUrlWithQuery(['status' => 'late'])"/>
        <x-stat :label="__('Absent')" :value="n($summary['absent'] ?? 0)" icon="x" tone="red" :href="request()->fullUrlWithQuery(['status' => 'absent'])"/>
        <x-stat :label="__('Leave')" :value="n($summary['leave'] ?? 0)" icon="calendar" :href="request()->fullUrlWithQuery(['status' => 'leave'])"/>
        <x-stat :label="__('OT hours')" :value="hm($otMinutes)" icon="clock" tone="accent" :hint="$flagged ? __(':n red flags', ['n' => n($flagged)]) : null" :href="request()->fullUrlWithQuery(['flagged' => 1])"/>
    </div>

    <div class="card">
        <form class="p-3 flex flex-wrap gap-2 border-b border-line">
            <input type="date" name="date" value="{{ $date->toDateString() }}" class="input w-auto" onchange="this.form.submit()">
            @include('hr.partials.emp-filters')
            <select name="status" class="input w-auto" onchange="this.form.submit()"><option value="">{{ __('Status') }}: {{ __('All') }}</option>
                @foreach(\App\Services\AttendanceService::STATUSES as $s)<option value="{{ $s }}" @selected(request('status') == $s)>{{ label($s) }}</option>@endforeach</select>
            <label class="inline-flex items-center gap-1 text-sm"><input type="checkbox" name="flagged" value="1" @checked(request('flagged')) onchange="this.form.submit()"> {{ __('OT red flags only') }}</label>
            <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('Search name / ID / card') }}" class="input w-auto">
        </form>
        <div class="table-wrap"><table class="tbl">
            <thead><tr><th>{{ __('ID') }}</th><th>{{ __('Name') }}</th><th>{{ __('Line') }}</th><th>{{ __('Shift') }}</th><th>{{ __('In') }}</th><th>{{ __('Out') }}</th><th>{{ __('Status') }}</th><th>{{ __('Late') }}</th><th>{{ __('Worked') }}</th><th>{{ __('OT') }}</th><th></th></tr></thead>
            <tbody>@forelse($rows as $d)
                <tr class="{{ $d->ot_flag ? 'bg-red-50 dark:bg-red-950/30' : '' }}">
                    <td>{{ bn_digits($d->employee?->employee_code) }}</td>
                    <td><a class="text-primary" href="{{ route('attendance.job-card', ['employee_id' => $d->employee_id, 'month' => $date->format('Y-m')]) }}">{{ $d->employee?->label }}</a><div class="text-xs text-muted">{{ $d->employee?->designation?->label }}</div></td>
                    <td>{{ $d->employee?->line?->name }}</td><td class="text-xs">{{ $d->shift?->name }}</td>
                    <td>{{ ftime($d->in_time) }}</td><td>{{ ftime($d->out_time) }}@if($d->out_time && $d->out_time->toDateString() !== $d->date->toDateString())<span class="text-xs text-muted"> (+১)</span>@endif</td>
                    <td><x-status :value="$d->status"/>@if($d->manual)<span class="badge badge-gray" title="{{ $d->remarks }}">{{ __('Corrected') }}</span>@endif @if($d->remarks && !$d->manual)<div class="text-xs text-muted">{{ __($d->remarks) }}</div>@endif</td>
                    <td>{{ $d->late_minutes ? n($d->late_minutes).' '.__('min') : '' }}</td>
                    <td>{{ $d->worked_minutes ? hm($d->worked_minutes) : '' }}</td>
                    <td class="whitespace-nowrap">@if($d->ot_minutes){{ hm($d->ot_minutes) }}@endif @if($d->ot_flag)<span class="badge badge-red" title="{{ $d->ot_flag_reason }}">⚑ {{ $d->ot_flag_reason }}</span>@endif</td>
                    <td class="text-right">@if(can('attendance.edit'))<a class="btn-light btn-sm" href="{{ route('attendance.corrections.create', ['employee_id' => $d->employee_id, 'date' => $d->date->toDateString()]) }}" title="{{ __('Request correction') }}"><x-icon name="edit" class="w-3.5 h-3.5"/></a>@endif</td>
                </tr>
            @empty<tr><td colspan="11" class="text-center text-muted py-8">{{ __('No attendance for this date. Import device data or run processing.') }}</td></tr>@endforelse</tbody>
        </table></div>
        <div class="p-3">{{ $rows->links() }}</div>
    </div>
</x-app-layout>
