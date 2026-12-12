<x-app-layout :title="$e->display_name">
    <x-page-header :title="$e->display_name" icon="user" :subtitle="n($e->employee_code).' · '.($e->designation?->label ?? '')">
        <a href="{{ route('employees.id-cards', ['ids' => [$e->id]]) }}" target="_blank" class="btn-light"><x-icon name="id" class="w-4 h-4"/>{{ __('ID card') }}</a>
        @if(can('hr_actions.create'))<a href="{{ route('hr-actions.create', ['employee_id' => $e->id]) }}" class="btn-light"><x-icon name="file" class="w-4 h-4"/>{{ __('HR action / letter') }}</a>@endif
        @if(can('employees.edit'))<a href="{{ route('employees.edit', $e) }}" class="btn-primary"><x-icon name="edit" class="w-4 h-4"/>{{ __('Edit') }}</a>@endif
    </x-page-header>
    <div class="grid lg:grid-cols-3 gap-5">
        <div class="card p-5 space-y-4">
            <div class="flex items-center gap-4">
                @if($e->photo)<img src="{{ $e->photoUrl() }}" class="h-24 w-24 rounded-xl object-cover" alt="">@else<div class="h-24 w-24 rounded-xl bg-primary-soft text-primary grid place-items-center text-3xl">{{ mb_substr($e->display_name, 0, 1) }}</div>@endif
                <div><div class="font-heading text-lg font-semibold">{{ $e->display_name }}</div><div class="text-sm text-muted">{{ $e->name_bn && app()->getLocale()==='bn' ? $e->name : $e->name_bn }}</div><x-status :value="$e->status"/></div>
            </div>
            <dl class="text-sm grid grid-cols-2 gap-x-3 gap-y-1.5">
                @foreach([
                    'Joining date' => fdate($e->joining_date), 'Service' => n($e->serviceYears()).' '.__('years').' '.n($e->serviceMonths() % 12).' '.__('months'),
                    'Date of birth' => $e->dob ? fdate($e->dob, null, false).' ('.n($e->ageOn()).' '.__('years').')' : '', 'Gender' => label($e->gender),
                    'NID' => $e->nid, 'Mobile' => $e->phone, 'Blood group' => $e->blood_group, 'Father' => $e->father_name, 'Mother' => $e->mother_name,
                    'Factory' => $e->factory?->label, 'Unit' => $e->unit?->label, 'Department' => $e->department?->label, 'Section' => $e->section?->label, 'Line' => $e->line?->label,
                    'Grade' => $e->wageGrade?->label, 'Shift' => $e->shift?->label, 'Payment' => label($e->payment_method).' '.($e->mobile_bank_no ?: $e->bank_account),
                    'Probation ends' => $e->probation_end_date ? fdate($e->probation_end_date, null, false) : '', 'Nominee' => trim($e->nominee_name.' '.($e->nominee_relation ? '('.$e->nominee_relation.')' : '')),
                ] as $k => $v)
                    @if($v)<dt class="text-muted">{{ __($k) }}</dt><dd>{{ $v }}</dd>@endif
                @endforeach
            </dl>
            @if($e->present_address)<div class="text-sm"><span class="text-muted">{{ __('Present address') }}:</span> {{ $e->present_address }}</div>@endif
            @if($e->permanent_address)<div class="text-sm"><span class="text-muted">{{ __('Permanent address') }}:</span> {{ $e->permanent_address }}</div>@endif
        </div>
        <div class="lg:col-span-2 space-y-5">
            <div class="card p-5">
                <h3 class="font-semibold mb-3">{{ __('Leave balance') }} ({{ n(now()->year) }})</h3>
                <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
                    @foreach($balances as $b)
                        <div class="rounded-lg bg-subtle p-3"><div class="text-xs text-muted">{{ $b['type']->label }}</div><div class="text-xl font-semibold">{{ n($b['balance']) }}</div><div class="text-xs text-muted">{{ __('used') }} {{ n($b['used']) }} / {{ n($b['entitled']) }}</div></div>
                    @endforeach
                </div>
            </div>
            <div class="card">
                <div class="p-4 font-semibold">{{ __('Salary history') }}</div>
                <div class="table-wrap"><table class="tbl"><thead><tr><th>{{ __('Effective') }}</th><th>{{ __('Gross') }}</th><th>{{ __('Basic') }}</th><th>{{ __('House rent') }}</th><th>{{ __('Medical') }}</th><th>{{ __('Conveyance') }}</th><th>{{ __('Food') }}</th><th>{{ __('Source') }}</th></tr></thead>
                <tbody>@forelse($e->salaries as $s)<tr><td>{{ fdate($s->effective_from, null, false) }}</td><td class="font-medium">{{ money($s->gross) }}</td><td>{{ money($s->basic) }}</td><td>{{ money($s->house_rent) }}</td><td>{{ money($s->medical) }}</td><td>{{ money($s->conveyance) }}</td><td>{{ money($s->food) }}</td><td>{{ label($s->source) }}</td></tr>
                @empty<tr><td colspan="8" class="text-muted text-center py-4">{{ __('No salary set.') }}</td></tr>@endforelse</tbody></table></div>
            </div>
            <div class="grid md:grid-cols-2 gap-5">
                <div class="card">
                    <div class="p-4 font-semibold">{{ __('Attendance — last 30 days') }}</div>
                    <div class="table-wrap max-h-72"><table class="tbl text-xs"><thead><tr><th>{{ __('Date') }}</th><th>{{ __('In') }}</th><th>{{ __('Out') }}</th><th>OT</th><th>{{ __('Status') }}</th></tr></thead>
                    <tbody>@forelse($attendance as $a)<tr><td>{{ fdate($a->date, 'd M', false) }}</td><td>{{ ftime($a->in_time) }}</td><td>{{ ftime($a->out_time) }}</td><td class="{{ $a->ot_flag ? 'text-red-600 font-semibold' : '' }}">{{ hm($a->ot_minutes) }}</td><td><x-status :value="$a->status"/></td></tr>
                    @empty<tr><td colspan="5" class="text-muted text-center py-4">{{ __('No attendance yet.') }}</td></tr>@endforelse</tbody></table></div>
                </div>
                <div class="card">
                    <div class="p-4 font-semibold">{{ __('HR actions & letters') }}</div>
                    <div class="divide-y divide-line">@forelse($e->hrActions->sortByDesc('effective_date') as $h)
                        <div class="px-4 py-2 text-sm flex justify-between"><span>{{ label($h->type) }} · {{ fdate($h->effective_date, null, false) }}</span><span class="flex gap-2"><x-status :value="$h->status"/><a target="_blank" href="{{ route('hr-actions.letter', $h) }}" class="text-primary">{{ __('Letter') }}</a></span></div>
                    @empty<div class="px-4 py-3 text-sm text-muted">{{ __('None') }}</div>@endforelse</div>
                    <div class="p-4 font-semibold border-t border-line">{{ __('Recent leave') }}</div>
                    <div class="divide-y divide-line">@forelse($leaves as $l)<div class="px-4 py-2 text-sm flex justify-between"><span>{{ $l->leaveType?->label }} · {{ fdate($l->from_date, 'd M', false) }}–{{ fdate($l->to_date, 'd M', false) }} ({{ n($l->days) }})</span><x-status :value="$l->status"/></div>@empty<div class="px-4 py-3 text-sm text-muted">{{ __('None') }}</div>@endforelse</div>
                </div>
            </div>
            <div class="card p-5">
                <h3 class="font-semibold mb-3">{{ __('Documents') }}</h3>
                <div class="divide-y divide-line mb-4">@forelse($e->documents as $d)
                    <div class="py-2 flex items-center justify-between text-sm"><a href="{{ asset('storage/'.$d->file_path) }}" target="_blank" class="text-primary">{{ $d->title }}</a>
                        <span class="flex items-center gap-2">@if($d->expiry_date)<span class="badge {{ $d->expiry_date->isPast() ? 'badge-red' : 'badge-gray' }}">{{ __('Expires') }} {{ fdate($d->expiry_date, null, false) }}</span>@endif
                        @if(can('employees.edit'))<form method="post" action="{{ route('employees.documents.delete', [$e, $d]) }}">@csrf @method('delete')<button class="text-red-600 text-xs">{{ __('Delete') }}</button></form>@endif</span></div>
                @empty<div class="text-sm text-muted py-2">{{ __('No documents uploaded.') }}</div>@endforelse</div>
                @if(can('employees.edit'))
                <form method="post" enctype="multipart/form-data" action="{{ route('employees.documents.store', $e) }}" class="grid sm:grid-cols-4 gap-2">@csrf
                    <input name="title" class="input" placeholder="{{ __('Title (NID, certificate…)') }}" required>
                    <input type="file" name="file" class="input py-1.5" required>
                    <input type="date" name="expiry_date" class="input" title="{{ __('Expiry date') }}">
                    <button class="btn-light"><x-icon name="upload" class="w-4 h-4"/>{{ __('Upload') }}</button>
                </form>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
