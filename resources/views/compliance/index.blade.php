<x-app-layout :title="__('Buyer Audit Pack')">
    <x-page-header :title="__('Buyer Audit Pack')" icon="shield" :subtitle="__('Every figure below is worked out from your records for the month chosen.')">
        <form class="flex gap-2" method="get">
            <input type="month" name="month" value="{{ $month->format('Y-m') }}" class="input" onchange="this.form.submit()">
            <a href="{{ route('compliance.pack', ['month' => $month->format('Y-m')]) }}" target="_blank" class="btn-primary"><x-icon name="download" class="w-4 h-4"/>{{ __('Download audit pack PDF') }}</a>
        </form>
    </x-page-header>

    @php($passed = collect($checks)->where(1, true)->count())
    <div class="grid sm:grid-cols-4 gap-4 mb-4">
        <x-stat :label="__('Checks passed')" :value="n($passed).' / '.n(count($checks))" icon="check-circle" :tone="$passed === count($checks) ? 'primary' : 'red'"/>
        <x-stat :label="__('Employees')" :value="n($workforce['total'])" icon="users" :hint="__('Female').' '.n($workforce['female'])"/>
        <x-stat :label="__('Youngest employee')" :value="$workforce['min_age'] !== null ? n($workforce['min_age']).' '.__('years') : '—'" icon="id"/>
        <x-stat :label="__('OT hours this month')" :value="n($hours['ot_hours'])" icon="clock" :tone="$hours['flagged_days'] ? 'red' : 'primary'" :hint="__(':n flagged days', ['n' => n($hours['flagged_days'])])"/>
    </div>

    <div class="grid lg:grid-cols-2 gap-4 mb-4">
        <div class="card">
            <div class="p-3 border-b border-line font-semibold">{{ __('Compliance checks') }} · {{ fmonth($month) }}</div>
            <ul class="divide-y divide-line">
                @foreach($checks as [$title, $ok, $note])
                    <li class="p-3 flex gap-3 items-start">
                        @if($ok === true)<x-icon name="check-circle" class="w-5 h-5 text-green-600 shrink-0"/>@elseif($ok === false)<x-icon name="x-circle" class="w-5 h-5 text-red-600 shrink-0"/>@else<x-icon name="clock" class="w-5 h-5 text-amber-600 shrink-0"/>@endif
                        <div><div class="font-medium">{{ $title }}</div><div class="text-sm text-muted">{{ $note }}</div></div>
                    </li>
                @endforeach
            </ul>
        </div>
        <div class="card">
            <div class="p-3 border-b border-line font-semibold">{{ __('Wage grades in force') }}</div>
            <div class="table-wrap"><table class="tbl">
                <thead><tr><th>{{ __('Grade') }}</th><th>{{ __('Effective from') }}</th><th class="text-right">{{ __('Minimum gross') }}</th><th class="text-right">{{ __('Basic') }}</th><th class="text-right">{{ __('Workers') }}</th></tr></thead>
                <tbody>@foreach($grades as $g)<tr>
                    <td class="font-medium">{{ localized_name($g['grade']) }}</td><td>{{ fdate($g['version']?->effective_from) ?: '—' }}</td>
                    <td class="text-right">{{ $g['version'] ? money($g['version']->gross) : '—' }}</td><td class="text-right">{{ $g['version'] ? money($g['version']->basic) : '—' }}</td><td class="text-right">{{ n($g['count']) }}</td>
                </tr>@endforeach</tbody>
            </table></div>
            @if($below->isNotEmpty())
                <div class="p-3 border-t border-line text-sm"><div class="font-semibold text-red-600 mb-1">{{ __('Workers paid below their grade') }}</div>
                    @foreach($below->take(10) as $b)<div>{{ $b['employee']->employee_code }} {{ localized_name($b['employee']) }}: {{ money($b['gross']) }} / {{ money($b['minimum']) }}</div>@endforeach
                </div>
            @endif
        </div>
    </div>

    <div class="grid lg:grid-cols-2 gap-4 mb-4">
        <div class="card">
            <div class="p-3 border-b border-line font-semibold flex justify-between">{{ __('Fire drills, last 12 months') }} @if(can('compliance.create'))<a class="text-primary text-sm" href="{{ route('res.create', 'fire-drills') }}">+ {{ __('Add') }}</a>@endif</div>
            <div class="table-wrap"><table class="tbl">
                <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Factory') }}</th><th class="text-right">{{ __('Evacuation (min)') }}</th><th class="text-right">{{ __('Participants') }}</th></tr></thead>
                <tbody>@forelse($drills as $d)<tr><td>{{ fdate($d->date) }}</td><td>{{ $d->factory ? localized_name($d->factory) : '—' }}</td><td class="text-right">{{ n($d->evacuation_minutes) }}</td><td class="text-right">{{ n($d->participants) }}</td></tr>
                @empty<tr><td colspan="4" class="text-center text-muted py-6">{{ __('No records found.') }}</td></tr>@endforelse</tbody>
            </table></div>
        </div>
        <div class="card">
            <div class="p-3 border-b border-line font-semibold flex justify-between">{{ __('Documents & Licences') }} @if(can('compliance.create'))<a class="text-primary text-sm" href="{{ route('res.create', 'compliance-documents') }}">+ {{ __('Add') }}</a>@endif</div>
            <div class="table-wrap"><table class="tbl">
                <thead><tr><th>{{ __('Document') }}</th><th>{{ __('Number') }}</th><th>{{ __('Expiry') }}</th><th>{{ __('Status') }}</th></tr></thead>
                <tbody>@forelse($docs as $d)<tr><td class="font-medium">{{ $d->title }}</td><td>{{ $d->doc_no }}</td><td>{{ fdate($d->expiry_date) ?: '—' }}</td>
                    <td><span class="badge {{ ['valid' => 'badge-green', 'expiring' => 'badge-amber', 'expired' => 'badge-red'][$d->state] }}">{{ __(ucfirst($d->state)) }}</span></td></tr>
                @empty<tr><td colspan="4" class="text-center text-muted py-6">{{ __('No records found.') }}</td></tr>@endforelse</tbody>
            </table></div>
        </div>
    </div>

    <div class="card">
        <div class="p-3 border-b border-line font-semibold flex justify-between">{{ __('Trainings, last 12 months') }} @if(can('compliance.create'))<a class="text-primary text-sm" href="{{ route('res.create', 'trainings') }}">+ {{ __('Add') }}</a>@endif</div>
        <div class="table-wrap"><table class="tbl">
            <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Title') }}</th><th>{{ __('Trainer') }}</th><th class="text-right">{{ __('Participants') }}</th><th class="text-right">{{ __('Hours') }}</th></tr></thead>
            <tbody>@forelse($trainings as $t)<tr><td>{{ fdate($t->date) }}</td><td class="font-medium">{{ $t->title }}</td><td>{{ $t->trainer }}</td><td class="text-right">{{ n($t->participants) }}</td><td class="text-right">{{ n($t->duration_hours) }}</td></tr>
            @empty<tr><td colspan="5" class="text-center text-muted py-6">{{ __('No records found.') }}</td></tr>@endforelse</tbody>
        </table></div>
    </div>
</x-app-layout>
