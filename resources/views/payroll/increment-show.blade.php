<x-app-layout :title="__('Annual Increment')">
    <x-page-header :title="__('Annual Increment').' — '.fmonth($run->effective_from)" icon="chart" :subtitle="n($run->percent).'% '.__('of basic').' · '.n($sum->c).' '.__('people').' · '.__('Monthly cost increase').' '.money($sum->n - $sum->o, 0)">
        <a href="{{ route('increments.show', [$run, 'format' => 'xlsx']) }}" class="btn-light"><x-icon name="download" class="w-4 h-4"/>Excel</a>
        @if($run->status === 'draft')
            @if(can('payroll.edit'))<form method="post" action="{{ route('increments.regenerate', $run) }}">@csrf<button class="btn-light"><x-icon name="refresh" class="w-4 h-4"/>{{ __('Recalculate') }}</button></form>@endif
            @if(can('payroll.approve'))<form method="post" action="{{ route('increments.approve', $run) }}" onsubmit="return confirm('{{ __('This writes new salaries for everyone in the list. Continue?') }}')">@csrf<button class="btn-primary"><x-icon name="check" class="w-4 h-4"/>{{ __('Approve & apply') }}</button></form>@endif
            @if(can('payroll.delete'))<form method="post" action="{{ route('increments.destroy', $run) }}" onsubmit="return confirm('{{ __('Delete this record?') }}')">@csrf @method('delete')<button class="btn-light text-red-600"><x-icon name="trash" class="w-4 h-4"/></button></form>@endif
        @else <x-status :value="$run->status"/> @endif
    </x-page-header>
    <div class="card"><div class="table-wrap"><table class="tbl">
        <thead><tr><th>{{ __('ID') }}</th><th>{{ __('Name') }}</th><th class="text-right">{{ __('Old basic') }}</th><th class="text-right">{{ __('New basic') }}</th><th class="text-right">{{ __('Old gross') }}</th><th class="text-right">{{ __('New gross') }}</th><th class="text-right">{{ __('Increase') }}</th></tr></thead>
        <tbody>@forelse($items as $i)
            <tr><td>{{ bn_digits($i->employee?->employee_code) }}</td><td>{{ $i->employee?->label }}<div class="text-xs text-muted">{{ $i->employee?->designation?->label }}</div></td><td class="text-right">{{ money($i->old_basic, 0) }}</td><td class="text-right">{{ money($i->new_basic, 0) }}</td><td class="text-right">{{ money($i->old_gross, 0) }}</td><td class="text-right font-semibold">{{ money($i->new_gross, 0) }}</td><td class="text-right text-green-700">+{{ money($i->new_gross - $i->old_gross, 0) }}</td></tr>
        @empty<tr><td colspan="7" class="text-center text-muted py-8">{{ __('No one qualifies for this rule.') }}</td></tr>@endforelse</tbody>
    </table></div><div class="p-3">{{ $items->links() }}</div></div>
</x-app-layout>
