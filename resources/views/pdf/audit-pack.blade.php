@include('pdf._style')
<style>h3{font-size:12pt;color:#0f766e;margin:14px 0 4px;border-bottom:0.6px solid #ccc}.ok{color:#15803d;font-weight:bold}.no{color:#b91c1c;font-weight:bold}.pd{color:#b45309;font-weight:bold}</style>
@include('pdf._letterhead')
<h2>{{ __('Social Compliance Audit Pack') }}</h2>
<p class="c m">{{ __('Month') }}: {{ fmonth($month) }} · {{ __('Period') }}: {{ fdate($from) }} – {{ fdate($to) }} · {{ __('Printed') }}: {{ fdate(now()) }}</p>

<h3>{{ __('Summary of checks') }}</h3>
<table class="t">
    <thead><tr><th style="width:6%">#</th><th>{{ __('Check') }}</th><th style="width:14%">{{ __('Result') }}</th><th>{{ __('Detail') }}</th></tr></thead>
    <tbody>@foreach($checks as $i => [$title, $ok, $note])<tr><td class="c">{{ n($i + 1) }}</td><td>{{ $title }}</td>
        <td class="c">@if($ok === true)<span class="ok">{{ __('Pass') }}</span>@elseif($ok === false)<span class="no">{{ __('Fail') }}</span>@else<span class="pd">{{ __('Pending') }}</span>@endif</td><td>{{ $note }}</td></tr>@endforeach</tbody>
</table>

<h3>{{ __('1. Company and factory profile') }}</h3>
<table class="t">
    <tr><td style="width:30%">{{ __('Company') }}</td><td>{{ $company?->name }} @if($company?->name_bn)({{ $company->name_bn }})@endif</td></tr>
    <tr><td>{{ __('Address') }}</td><td>{{ $company?->address_bn ?: $company?->address }}</td></tr>
    @if($company?->bin_no)<tr><td>{{ __('BIN') }}</td><td>{{ bnf($company->bin_no) }}</td></tr>@endif
    @foreach($factories as $f)<tr><td>{{ __('Factory') }}</td><td>{{ localized_name($f) }}: {{ $f->address }} · {{ __('Units') }}: {{ $f->units->map(fn ($u) => localized_name($u))->join(', ') ?: '—' }}</td></tr>@endforeach
    <tr><td>{{ __('Sewing lines') }}</td><td>{{ n($lines) }}</td></tr>
</table>

<h3>{{ __('2. Workforce') }}</h3>
<table class="t">
    <tr><td>{{ __('Total employees') }}</td><td class="r">{{ n($workforce['total']) }}</td><td>{{ __('Workers') }}</td><td class="r">{{ n($workforce['workers']) }}</td><td>{{ __('Staff') }}</td><td class="r">{{ n($workforce['staff']) }}</td></tr>
    <tr><td>{{ __('Male') }}</td><td class="r">{{ n($workforce['male']) }}</td><td>{{ __('Female') }}</td><td class="r">{{ n($workforce['female']) }}</td><td>{{ __('Female %') }}</td><td class="r">{{ $workforce['total'] ? n(round($workforce['female'] * 100 / $workforce['total'], 1)) : '—' }}</td></tr>
</table>
<table class="t" style="margin-top:6px">
    <thead><tr><th>{{ __('Department') }}</th><th class="r">{{ __('Male') }}</th><th class="r">{{ __('Female') }}</th><th class="r">{{ __('Total') }}</th></tr></thead>
    <tbody>@foreach($workforce['by_dept'] as $d => $r)<tr><td>{{ $d }}</td><td class="r">{{ n($r['male']) }}</td><td class="r">{{ n($r['female']) }}</td><td class="r">{{ n($r['total']) }}</td></tr>@endforeach</tbody>
</table>

<h3>{{ __('3. Age verification') }}</h3>
<p>{{ __('Youngest employee') }}: <b>{{ $workforce['min_age'] !== null ? n($workforce['min_age']).' '.__('years') : '—' }}</b> · {{ __('Average age') }}: {{ $workforce['avg_age'] !== null ? n($workforce['avg_age']) : '—' }} · {{ __('Employees under 18') }}: <b class="{{ $under18->isEmpty() ? 'ok' : 'no' }}">{{ n($under18->count()) }}</b></p>
<p class="m">{{ __('The system refuses to save a new employee under 18 years old; age is checked against the date of birth on the national ID or birth certificate.') }}</p>

<h3>{{ __('4. Wages') }}</h3>
<table class="t">
    <thead><tr><th>{{ __('Grade') }}</th><th>{{ __('Effective from') }}</th><th class="r">{{ __('Minimum gross') }}</th><th class="r">{{ __('Basic') }}</th><th class="r">{{ __('House rent') }}</th><th class="r">{{ __('Medical') }}</th><th class="r">{{ __('Conveyance') }}</th><th class="r">{{ __('Food') }}</th><th class="r">{{ __('Workers') }}</th></tr></thead>
    <tbody>@foreach($grades as $g)@php($v = $g['version'])<tr><td>{{ localized_name($g['grade']) }}</td><td>{{ fdate($v?->effective_from) ?: '—' }}</td>
        <td class="r">{{ $v ? money($v->gross) : '—' }}</td><td class="r">{{ $v?->basic ? money($v->basic) : '—' }}</td><td class="r">{{ $v?->house_rent ? money($v->house_rent) : '—' }}</td><td class="r">{{ $v?->medical ? money($v->medical) : '—' }}</td><td class="r">{{ $v?->conveyance ? money($v->conveyance) : '—' }}</td><td class="r">{{ $v?->food ? money($v->food) : '—' }}</td><td class="r">{{ n($g['count']) }}</td></tr>@endforeach</tbody>
</table>
<p>{{ __('Workers paid below their grade minimum') }}: <b class="{{ $below->isEmpty() ? 'ok' : 'no' }}">{{ n($below->count()) }}</b></p>
@if($below->isNotEmpty())<table class="t"><thead><tr><th>{{ __('ID') }}</th><th>{{ __('Name') }}</th><th>{{ __('Grade') }}</th><th class="r">{{ __('Gross') }}</th><th class="r">{{ __('Minimum') }}</th></tr></thead>
    <tbody>@foreach($below as $b)<tr><td>{{ $b['employee']->employee_code }}</td><td>{{ localized_name($b['employee']) }}</td><td>{{ $b['grade'] }}</td><td class="r">{{ money($b['gross']) }}</td><td class="r">{{ money($b['minimum']) }}</td></tr>@endforeach</tbody></table>@endif
<table class="t" style="margin-top:6px">
    <tr><td>{{ __('Workers in payroll') }}</td><td class="r">{{ n($payroll['workers']) }}</td><td>{{ __('Gross earning') }}</td><td class="r">{{ money($payroll['gross']) }}</td></tr>
    <tr><td>{{ __('OT paid') }}</td><td class="r">{{ money($payroll['ot']) }}</td><td>{{ __('Net paid') }}</td><td class="r">{{ money($payroll['net']) }}</td></tr>
    <tr><td>{{ __('Wage payment due by') }}</td><td class="r">{{ fdate($payroll['due']) }}</td><td>{{ __('Payroll locked on') }}</td><td class="r">{{ $payroll['locked'] ? fdate($payroll['locked']) : __('Not locked yet') }}</td></tr>
</table>

<h3>{{ __('5. Working hours and overtime') }}</h3>
<table class="t">
    <tr><td>{{ __('Worker-days worked') }}</td><td class="r">{{ n($hours['worker_days']) }}</td><td>{{ __('Average hours a day') }}</td><td class="r">{{ n($hours['avg_hours']) }}</td></tr>
    <tr><td>{{ __('Longest day (hours)') }}</td><td class="r">{{ n($hours['max_day_hours']) }}</td><td>{{ __('Longest week (hours)') }}</td><td class="r">{{ n($hours['max_week_hours']) }}</td></tr>
    <tr><td>{{ __('Total OT hours') }}</td><td class="r">{{ n($hours['ot_hours']) }}</td><td>{{ __('Average OT a day') }}</td><td class="r">{{ n($hours['avg_ot']) }}</td></tr>
    <tr><td>{{ __('Days with OT over :n hours', ['n' => n($hours['daily_limit'])]) }}</td><td class="r">{{ n($hours['days_over_daily']) }}</td><td>{{ __('Worker-weeks over 60 hours') }}</td><td class="r">{{ n($hours['weeks_over_60']) }}</td></tr>
    <tr><td>{{ __('OT red-flag days') }}</td><td class="r">{{ n($hours['flagged_days']) }}</td><td>{{ __('Workers flagged') }}</td><td class="r">{{ n($hours['flagged_workers']) }}</td></tr>
</table>
@if($reasons->isNotEmpty())<p class="m">{{ __('Flag reasons') }}: @foreach($reasons as $r => $c){{ $r }} ({{ n($c) }})@if(! $loop->last), @endif @endforeach</p>@endif
<p class="m">{{ __('OT hours are the real clock hours from the attendance machine; nothing is capped or edited for this report.') }}</p>

<h3>{{ __('6. Leave and separation') }}</h3>
<table class="t">
    <thead><tr><th>{{ __('Leave type') }}</th><th class="r">{{ __('Applications') }}</th><th class="r">{{ __('Days') }}</th></tr></thead>
    <tbody>@forelse($leave as $t => $r)<tr><td>{{ $t }}</td><td class="r">{{ n($r['count']) }}</td><td class="r">{{ n($r['days']) }}</td></tr>@empty<tr><td colspan="3" class="c m">{{ __('No leave this month.') }}</td></tr>@endforelse</tbody>
</table>
<p>{{ __('Workers on maternity leave') }}: {{ n($maternity) }} · {{ __('Separations') }}: @forelse($separations as $t => $c){{ label($t) }} {{ n($c) }}@if(! $loop->last), @endif @empty {{ n(0) }} @endforelse</p>

<h3>{{ __('7. Fire safety and training') }}</h3>
<table class="t">
    <thead><tr><th>{{ __('Drill date') }}</th><th>{{ __('Factory') }}</th><th class="r">{{ __('Evacuation (min)') }}</th><th class="r">{{ __('Participants') }}</th><th>{{ __('Conducted by') }}</th></tr></thead>
    <tbody>@forelse($drills as $d)<tr><td>{{ fdate($d->date) }}</td><td>{{ $d->factory ? localized_name($d->factory) : '—' }}</td><td class="r">{{ n($d->evacuation_minutes) }}</td><td class="r">{{ n($d->participants) }}</td><td>{{ $d->conducted_by }}</td></tr>
    @empty<tr><td colspan="5" class="c no">{{ __('No fire drill recorded in the last 12 months.') }}</td></tr>@endforelse</tbody>
</table>
<table class="t" style="margin-top:6px">
    <thead><tr><th>{{ __('Training date') }}</th><th>{{ __('Title') }}</th><th>{{ __('Trainer') }}</th><th class="r">{{ __('Participants') }}</th><th class="r">{{ __('Hours') }}</th></tr></thead>
    <tbody>@forelse($trainings as $t)<tr><td>{{ fdate($t->date) }}</td><td>{{ $t->title }}</td><td>{{ $t->trainer }}</td><td class="r">{{ n($t->participants) }}</td><td class="r">{{ n($t->duration_hours) }}</td></tr>
    @empty<tr><td colspan="5" class="c m">{{ __('No training recorded in the last 12 months.') }}</td></tr>@endforelse</tbody>
</table>

<h3>{{ __('8. Licences and certificates') }}</h3>
<table class="t">
    <thead><tr><th>{{ __('Document') }}</th><th>{{ __('Number') }}</th><th>{{ __('Issued by') }}</th><th>{{ __('Issue date') }}</th><th>{{ __('Expiry') }}</th><th>{{ __('Status') }}</th></tr></thead>
    <tbody>@forelse($docs as $d)<tr><td>{{ $d->title }}</td><td>{{ $d->doc_no }}</td><td>{{ $d->issued_by }}</td><td>{{ fdate($d->issue_date) }}</td><td>{{ fdate($d->expiry_date) ?: '—' }}</td>
        <td class="c"><span class="{{ ['valid' => 'ok', 'expiring' => 'pd', 'expired' => 'no'][$d->state] }}">{{ __(ucfirst($d->state)) }}</span></td></tr>
    @empty<tr><td colspan="6" class="c m">{{ __('No records found.') }}</td></tr>@endforelse</tbody>
</table>

<table class="sig"><tr><td><span>{{ __('Prepared by (HR & Compliance)') }}</span></td><td><span>{{ __('Checked by') }}</span></td><td><span>{{ __('Factory Manager') }}</span></td></tr></table>
