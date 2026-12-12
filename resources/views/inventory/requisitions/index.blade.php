<x-app-layout :title="__('Requisitions')">
    <x-page-header :title="__('Requisitions')" icon="clipboard" :subtitle="__('Store requisitions from departments, approved before a purchase order is raised.')">
        @if(can('procurement.create'))<a href="{{ route('requisitions.create') }}" class="btn-primary"><x-icon name="plus" class="w-4 h-4"/>{{ __('New requisition') }}</a>@endif
    </x-page-header>
    <div class="card">
        <form class="p-3 border-b border-line flex gap-2"><select name="status" class="input w-auto" onchange="this.form.submit()"><option value="">{{ __('Status') }}: {{ __('All') }}</option>@foreach(['pending', 'approved', 'ordered', 'rejected'] as $s)<option value="{{ $s }}" @selected(request('status') == $s)>{{ label($s) }}</option>@endforeach</select></form>
        <div class="table-wrap"><table class="tbl">
            <thead><tr><th>{{ __('No.') }}</th><th>{{ __('Date') }}</th><th>{{ __('Order') }}</th><th>{{ __('Department') }}</th><th class="text-right">{{ __('Lines') }}</th><th>{{ __('Status') }}</th></tr></thead>
            <tbody>@forelse($rows as $r)<tr>
                <td><a class="text-primary font-medium" href="{{ route('requisitions.show', $r) }}">{{ $r->req_no }}</a></td><td>{{ fdate($r->date) }}</td>
                <td>{{ $r->order?->po_no ?? '—' }}</td><td>{{ $r->department ? label($r->department) : '—' }}</td><td class="text-right">{{ n($r->lines_count) }}</td><td><x-status :value="$r->status"/></td>
            </tr>@empty<tr><td colspan="6" class="text-center text-muted py-8">{{ __('No records found.') }}</td></tr>@endforelse</tbody>
        </table></div><div class="p-3">{{ $rows->links() }}</div>
    </div>
</x-app-layout>
