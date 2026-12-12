<x-app-layout :title="$run->title">
    <x-page-header :title="$run->title" icon="award" :subtitle="fdate($run->festival_date).' · '.n($run->percent).'% '.__($run->basis === 'gross' ? 'Gross' : 'Basic').' · '.__('Total').' '.money($run->total, 0)">
        <a href="{{ route('bonus.show', [$run, 'format' => 'xlsx']) }}" class="btn-light"><x-icon name="download" class="w-4 h-4"/>Excel</a>
        <a target="_blank" href="{{ route('bonus.show', [$run, 'format' => 'pdf']) }}" class="btn-light"><x-icon name="printer" class="w-4 h-4"/>PDF</a>
        @if($run->status === 'draft')
            @if(can('payroll.edit'))<form method="post" action="{{ route('bonus.regenerate', $run) }}">@csrf<button class="btn-light"><x-icon name="refresh" class="w-4 h-4"/>{{ __('Recalculate') }}</button></form>@endif
            @if(can('payroll.approve'))<form method="post" action="{{ route('bonus.approve', $run) }}">@csrf<button class="btn-primary"><x-icon name="check" class="w-4 h-4"/>{{ __('Approve') }}</button></form>@endif
            @if(can('payroll.delete'))<form method="post" action="{{ route('bonus.destroy', $run) }}" onsubmit="return confirm('{{ __('Delete this record?') }}')">@csrf @method('delete')<button class="btn-light text-red-600"><x-icon name="trash" class="w-4 h-4"/></button></form>@endif
        @else <x-status :value="$run->status"/> @endif
    </x-page-header>
    <div class="card">
        <form class="p-3 border-b border-line"><input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('Search name / ID') }}" class="input w-64"></form>
        <div class="table-wrap"><table class="tbl">
            <thead><tr><th>{{ __('ID') }}</th><th>{{ __('Name') }}</th><th>{{ __('Line') }}</th><th class="text-right">{{ __('Service months') }}</th><th class="text-right">{{ __('Base') }}</th><th class="text-right">%</th><th class="text-right">{{ __('Amount') }}</th></tr></thead>
            <tbody>@forelse($items as $i)
                <tr><td>{{ bn_digits($i->employee?->employee_code) }}</td><td>{{ $i->employee?->label }}<div class="text-xs text-muted">{{ $i->employee?->designation?->label }}</div></td><td>{{ $i->employee?->line?->name }}</td><td class="text-right">{{ n($i->service_months) }}</td><td class="text-right">{{ money($i->base_amount, 0) }}</td><td class="text-right">{{ n($i->percent) }}</td><td class="text-right font-semibold">{{ money($i->amount, 0) }}</td></tr>
            @empty<tr><td colspan="7" class="text-center text-muted py-8">{{ __('No records found.') }}</td></tr>@endforelse</tbody>
        </table></div><div class="p-3">{{ $items->links() }}</div>
    </div>
</x-app-layout>
