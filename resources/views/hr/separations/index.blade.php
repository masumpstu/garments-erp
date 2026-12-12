<x-app-layout :title="__('Separation & Settlement')">
    <x-page-header :title="__('Separation & Settlement')" icon="logout">
        @if(can('separation.create'))<a href="{{ route('separations.create') }}" class="btn-primary"><x-icon name="plus" class="w-4 h-4"/>{{ __('New separation') }}</a>@endif
    </x-page-header>
    @if($retiring->isNotEmpty())<div class="card p-4 mb-5 text-sm"><b>{{ __('Reaching retirement age soon') }}:</b> @foreach($retiring as $e)<span class="badge badge-amber mr-1">{{ $e->label }} ({{ n($e->ageOn()) }})</span>@endforeach</div>@endif
    <div class="card">
        <form class="p-3 flex flex-wrap gap-2 border-b border-line">
            <select name="type" class="input w-auto" onchange="this.form.submit()"><option value="">{{ __('Type') }}: {{ __('All') }}</option>@foreach(\App\Http\Controllers\Hr\SeparationController::TYPES as $t)<option value="{{ $t }}" @selected(request('type')==$t)>{{ label($t) }}</option>@endforeach</select>
            <select name="status" class="input w-auto" onchange="this.form.submit()"><option value="">{{ __('Status') }}: {{ __('All') }}</option>@foreach(['pending','approved'] as $t)<option value="{{ $t }}" @selected(request('status')==$t)>{{ label($t) }}</option>@endforeach</select>
        </form>
        <div class="table-wrap"><table class="tbl">
            <thead><tr><th>{{ __('Employee') }}</th><th>{{ __('Type') }}</th><th>{{ __('Last working day') }}</th><th class="text-right">{{ __('Net payable') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
            <tbody>@forelse($rows as $s)<tr><td>{{ $s->employee?->label }}</td><td>{{ label($s->type) }}</td><td>{{ fdate($s->last_working_date, null, false) }}</td><td class="text-right font-medium">{{ money($s->total_payable) }}</td><td><x-status :value="$s->status"/></td>
                <td class="text-right"><a href="{{ route('separations.show', $s) }}" class="btn-light btn-sm"><x-icon name="eye" class="w-3.5 h-3.5"/></a> <a target="_blank" href="{{ route('separations.pdf', $s) }}" class="btn-light btn-sm"><x-icon name="printer" class="w-3.5 h-3.5"/></a></td></tr>
            @empty<tr><td colspan="6" class="text-center text-muted py-8">{{ __('No records found.') }}</td></tr>@endforelse</tbody>
        </table></div>
        <div class="p-3">{{ $rows->links() }}</div>
    </div>
</x-app-layout>
