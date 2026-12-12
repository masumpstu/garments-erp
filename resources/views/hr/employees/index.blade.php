<x-app-layout :title="__('Employees')">
    <x-page-header :title="__('Employees')" icon="users" :subtitle="__(':n employees', ['n' => n($count)])">
        @if(can('employees.create'))
        <div x-data="{ o:false }" class="relative">
            <button class="btn-light" @click="o=!o"><x-icon name="upload" class="w-4 h-4"/>{{ __('Import') }}</button>
            <div x-show="o" x-cloak @click.outside="o=false" class="absolute right-0 mt-2 w-72 card p-3 z-20 text-sm">
                <form method="post" enctype="multipart/form-data" action="{{ route('employees.import') }}" class="space-y-2">@csrf
                    <input type="file" name="file" accept=".xlsx,.csv" class="input py-1" required>
                    <div class="flex gap-2"><button class="btn-primary btn-sm">{{ __('Upload') }}</button><a class="btn-light btn-sm" data-no-transition href="{{ route('employees.template') }}">{{ __('Template') }}</a></div>
                </form>
            </div>
        </div>
        @endif
        @if(can('employees.export'))<a class="btn-light" data-no-transition href="{{ request()->fullUrlWithQuery(['export' => 'xlsx']) }}"><x-icon name="download" class="w-4 h-4"/>Excel</a>@endif
        @if(can('employees.create'))<a href="{{ route('employees.create') }}" class="btn-primary"><x-icon name="plus" class="w-4 h-4"/>{{ __('New employee') }}</a>@endif
    </x-page-header>
    @if(session('import_errors'))<div class="card p-3 mb-4 text-sm text-red-700">@foreach(session('import_errors') as $er)<div>{{ $er }}</div>@endforeach</div>@endif
    <div class="card">
        <form class="p-3 flex flex-wrap gap-2 border-b border-line" method="get">
            <input name="q" value="{{ request('q') }}" class="input flex-1 min-w-48" placeholder="{{ __('ID, name, mobile, NID, card...') }}">
            @include('hr.partials.emp-filters')
            <select name="status" class="input w-auto" onchange="this.form.submit()"><option value="">{{ __('Status') }}: {{ __('Working') }}</option>@foreach(['probation','active','separated'] as $s)<option value="{{ $s }}" @selected(request('status')==$s)>{{ label($s) }}</option>@endforeach</select>
            <select name="employee_type" class="input w-auto" onchange="this.form.submit()"><option value="">{{ __('Type') }}: {{ __('All') }}</option><option value="worker" @selected(request('employee_type')=='worker')>{{ __('Worker') }}</option><option value="staff" @selected(request('employee_type')=='staff')>{{ __('Staff') }}</option></select>
            <button class="btn-light"><x-icon name="filter" class="w-4 h-4"/>{{ __('Filter') }}</button>
        </form>
        <form method="get" action="{{ route('employees.id-cards') }}" target="_blank" x-data="{ all:false }">
        <x-skeleton-table/>
        <div class="table-wrap hidden" data-after-load>
            <table class="tbl">
                <thead><tr><th class="w-8"><input type="checkbox" class="rounded" @change="all=$event.target.checked; $root.querySelectorAll('.rowchk').forEach(c=>c.checked=all)"></th>
                    <th>{{ __('Employee') }}</th><th>{{ __('Designation') }}</th><th>{{ __('Department') }} / {{ __('Line') }}</th><th>{{ __('Joining') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
                <tbody>@forelse($rows as $e)
                    <tr>
                        <td><input type="checkbox" name="ids[]" value="{{ $e->id }}" class="rowchk rounded"></td>
                        <td><a href="{{ route('employees.show', $e) }}" class="flex items-center gap-2">
                            @if($e->photo)<img src="{{ $e->photoUrl() }}" class="h-9 w-9 rounded-full object-cover" alt="">@else<span class="h-9 w-9 rounded-full bg-primary-soft text-primary grid place-items-center text-sm">{{ mb_substr($e->display_name, 0, 1) }}</span>@endif
                            <span><span class="font-medium">{{ $e->display_name }}</span><span class="block text-xs text-muted">{{ n($e->employee_code) }} @if($e->punch_card_no)· {{ __('Card') }} {{ n($e->punch_card_no) }}@endif</span></span></a></td>
                        <td>{{ $e->designation?->label }}<div class="text-xs text-muted">{{ label($e->employee_type) }} · {{ label($e->salary_type) }}</div></td>
                        <td>{{ $e->department?->label }}<div class="text-xs text-muted">{{ $e->section?->label }} {{ $e->line ? '· '.$e->line->label : '' }}</div></td>
                        <td class="whitespace-nowrap">{{ fdate($e->joining_date, null, false) }}</td>
                        <td><x-status :value="$e->status"/></td>
                        <td class="text-right whitespace-nowrap">
                            <a href="{{ route('employees.show', $e) }}" class="btn-light btn-sm"><x-icon name="eye" class="w-3.5 h-3.5"/></a>
                            @if(can('employees.edit'))<a href="{{ route('employees.edit', $e) }}" class="btn-light btn-sm"><x-icon name="edit" class="w-3.5 h-3.5"/></a>@endif
                        </td>
                    </tr>
                @empty<tr><td colspan="7" class="text-center text-muted py-10">{{ __('No records found.') }}</td></tr>@endforelse</tbody>
            </table>
        </div>
        <div class="p-3 flex flex-wrap items-center justify-between gap-2 border-t border-line">
            <button class="btn-light btn-sm"><x-icon name="id" class="w-4 h-4"/>{{ __('Print ID cards of selected') }}</button>
            {{ $rows->links() }}
        </div>
        </form>
    </div>
</x-app-layout>
