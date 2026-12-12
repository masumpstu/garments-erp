<x-app-layout :title="__('HR Actions & Letters')">
    <x-page-header :title="__('HR Actions & Letters')" icon="file" :subtitle="__('Confirmation, promotion, increment, transfer, show-cause and warning letters')">
        @if(can('hr_actions.create'))<a href="{{ route('hr-actions.create') }}" class="btn-primary"><x-icon name="plus" class="w-4 h-4"/>{{ __('New action') }}</a>@endif
    </x-page-header>
    @if($due->isNotEmpty())
        <div class="card p-4 mb-5">
            <div class="font-semibold mb-2 flex items-center gap-2"><x-icon name="bell" class="w-4 h-4 text-accent"/>{{ __('Probation ending within 15 days') }} ({{ n($due->count()) }})</div>
            <div class="flex flex-wrap gap-2 text-sm">@foreach($due as $e)<a href="{{ route('hr-actions.create', ['employee_id' => $e->id, 'type' => 'confirmation']) }}" class="badge {{ $e->probation_end_date->isPast() ? 'badge-red' : 'badge-amber' }}">{{ $e->label }} · {{ fdate($e->probation_end_date, 'd M', false) }}</a>@endforeach</div>
        </div>
    @endif
    <div class="card">
        <form class="p-3 flex flex-wrap gap-2 border-b border-line">
            <select name="type" class="input w-auto" onchange="this.form.submit()"><option value="">{{ __('Type') }}: {{ __('All') }}</option>@foreach(\App\Http\Controllers\Hr\HrActionController::TYPES as $t)<option value="{{ $t }}" @selected(request('type')==$t)>{{ label($t) }}</option>@endforeach</select>
            <select name="status" class="input w-auto" onchange="this.form.submit()"><option value="">{{ __('Status') }}: {{ __('All') }}</option>@foreach(['pending','approved','issued','rejected'] as $t)<option value="{{ $t }}" @selected(request('status')==$t)>{{ label($t) }}</option>@endforeach</select>
        </form>
        <div class="table-wrap"><table class="tbl">
            <thead><tr><th>{{ __('Ref') }}</th><th>{{ __('Employee') }}</th><th>{{ __('Type') }}</th><th>{{ __('Effective') }}</th><th>{{ __('Details') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
            <tbody>@forelse($rows as $a)
                <tr><td class="text-xs">{{ $a->reference_no }}</td><td><a class="text-primary" href="{{ route('employees.show', $a->employee_id) }}">{{ $a->employee?->label }}</a></td><td>{{ label($a->type) }}</td><td>{{ fdate($a->effective_date, null, false) }}</td>
                    <td class="text-xs">@php $d = $a->details ?? []; @endphp
                        @if(!empty($d['new_gross'])){{ __('Gross') }}: {{ money($d['old_gross'] ?? 0, 0) }} → <b>{{ money($d['new_gross'], 0) }}</b>@endif
                        @if(!empty($d['new_designation'])) · {{ $d['new_designation'] }}@endif
                        @if(!empty($d['to_text'])){{ __('To') }}: {{ $d['to_text'] }}@endif
                        @if(!empty($d['allegation'])){{ \Str::limit($d['allegation'], 60) }}@endif</td>
                    <td><x-status :value="$a->status"/></td>
                    <td class="text-right whitespace-nowrap">
                        <a target="_blank" href="{{ route('hr-actions.letter', $a) }}" class="btn-light btn-sm"><x-icon name="printer" class="w-3.5 h-3.5"/>{{ __('Letter') }}</a>
                        @if($a->status === 'pending' && can('hr_actions.approve'))
                            <form method="post" action="{{ route('hr-actions.approve', $a) }}" class="inline">@csrf<button class="btn-primary btn-sm">{{ __('Approve') }}</button></form>
                            <form method="post" action="{{ route('hr-actions.reject', $a) }}" class="inline">@csrf<button class="btn-light btn-sm">{{ __('Reject') }}</button></form>
                        @endif
                        <div x-data="{o:false}" class="inline-block text-left relative"><button class="btn-light btn-sm" @click="o=!o"><x-icon name="edit" class="w-3.5 h-3.5"/></button>
                            <form x-show="o" x-cloak @click.outside="o=false" method="post" action="{{ route('hr-actions.update', $a) }}" class="absolute right-0 z-20 mt-1 w-[32rem] max-w-[90vw] card p-3 space-y-2">@csrf @method('put')
                                <textarea name="letter_body" rows="10" class="input">{{ $a->letter_body }}</textarea><button class="btn-primary btn-sm">{{ __('Save letter text') }}</button></form></div>
                    </td></tr>
            @empty<tr><td colspan="7" class="text-center text-muted py-8">{{ __('No records found.') }}</td></tr>@endforelse</tbody>
        </table></div>
        <div class="p-3">{{ $rows->links() }}</div>
    </div>
</x-app-layout>
