<x-app-layout :title="__('Vouchers')">
    <x-page-header :title="__('Vouchers')" icon="file" :subtitle="__('Payroll, goods received, store issues, bonus and export invoices post here by themselves.')">
        <a href="{{ request()->fullUrlWithQuery(['export' => 'xlsx']) }}" class="btn-light"><x-icon name="download" class="w-4 h-4"/>Excel</a>
        @if(can('accounts.create'))<a href="{{ route('vouchers.create') }}" class="btn-primary"><x-icon name="plus" class="w-4 h-4"/>{{ __('New voucher') }}</a>@endif
    </x-page-header>
    <div class="card">
        <form class="p-3 border-b border-line flex flex-wrap gap-2">
            <input name="q" value="{{ request('q') }}" placeholder="{{ __('Search') }}" class="input w-48">
            <select name="type" class="input w-auto"><option value="">{{ __('Type') }}: {{ __('All') }}</option>@foreach(\App\Services\AccountingService::TYPES as $k => $v)<option value="{{ $k }}" @selected(request('type') == $k)>{{ __($v) }}</option>@endforeach</select>
            <select name="source" class="input w-auto"><option value="">{{ __('Source') }}: {{ __('All') }}</option><option value="manual" @selected(request('source') == 'manual')>{{ __('Manual') }}</option><option value="auto" @selected(request('source') == 'auto')>{{ __('Automatic') }}</option></select>
            <input type="date" name="from" value="{{ request('from') }}" class="input w-auto"><input type="date" name="to" value="{{ request('to') }}" class="input w-auto">
            <button class="btn-light">{{ __('Show') }}</button>
        </form>
        <div class="table-wrap"><table class="tbl">
            <thead><tr><th>{{ __('No.') }}</th><th>{{ __('Date') }}</th><th>{{ __('Type') }}</th><th>{{ __('Narration') }}</th><th>{{ __('Source') }}</th><th>{{ __('Order') }}</th><th class="text-right">{{ __('Amount') }}</th></tr></thead>
            <tbody>@forelse($rows as $v)<tr>
                <td><a class="text-primary font-medium" href="{{ route('vouchers.show', $v) }}">{{ $v->voucher_no }}</a></td><td>{{ fdate($v->date) }}</td><td>{{ label($v->type) }}</td>
                <td class="max-w-md truncate">{{ $v->narration }}</td><td><span class="badge {{ $v->ref_type ? 'badge-blue' : 'badge-gray' }}">{{ $v->ref_type ? label($v->ref_type) : __('Manual') }}</span></td>
                <td>{{ $v->order?->po_no ?? '—' }}</td><td class="text-right">{{ money($v->total) }}</td>
            </tr>@empty<tr><td colspan="7" class="text-center text-muted py-8">{{ __('No records found.') }}</td></tr>@endforelse</tbody>
        </table></div><div class="p-3">{{ $rows->links() }}</div>
    </div>
</x-app-layout>
