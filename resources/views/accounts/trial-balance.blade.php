<x-app-layout :title="__('Trial Balance')">
    <x-page-header :title="__('Trial Balance')" icon="bar" :subtitle="__('As on :d', ['d' => fdate($to)])">
        <a href="{{ request()->fullUrlWithQuery(['export' => 'xlsx']) }}" class="btn-light"><x-icon name="download" class="w-4 h-4"/>Excel</a>
        <a target="_blank" href="{{ request()->fullUrlWithQuery(['export' => 'pdf']) }}" class="btn-light"><x-icon name="file" class="w-4 h-4"/>PDF</a>
        <button onclick="window.print()" class="btn-primary"><x-icon name="printer" class="w-4 h-4"/>{{ __('Print') }}</button>
    </x-page-header>
    <div class="grid sm:grid-cols-3 gap-4 mb-4">
        <x-stat :label="__('Income')" :value="money($income)" icon="chart" tone="green"/>
        <x-stat :label="__('Expense')" :value="money($expense)" icon="alert" tone="red"/>
        <x-stat :label="__('Net profit / (loss)')" :value="money($income - $expense)" icon="chart" :tone="$income >= $expense ? 'green' : 'red'"/>
    </div>
    <div class="card">
        <form class="p-3 border-b border-line flex flex-wrap gap-2 items-center no-print">
            <input type="date" name="to" value="{{ $to }}" class="input w-auto">
            <label class="inline-flex items-center gap-1 text-sm"><input type="checkbox" name="all" value="1" @checked(request('all'))> {{ __('Show accounts with no balance') }}</label>
            <button class="btn-light">{{ __('Show') }}</button>
        </form>
        <div class="p-3">
            <x-print-head :title="__('Trial Balance')" :sub="__('As on :d', ['d' => fdate($to)])"/>
            <div class="table-wrap"><table class="tbl tbl-print">
                <thead><tr><th>{{ __('Code') }}</th><th>{{ __('Account') }}</th><th>{{ __('Type') }}</th><th class="text-right">{{ __('Debit') }}</th><th class="text-right">{{ __('Credit') }}</th></tr></thead>
                <tbody>@forelse($rows as $h)<tr>
                    <td>{{ $h->code }}</td><td><a class="text-primary" href="{{ route('accounts.ledger', ['account' => $h->id, 'from' => \Carbon\Carbon::parse($to)->startOfYear()->toDateString(), 'to' => $to]) }}">{{ $h->name }}</a></td><td>{{ label($h->type) }}</td>
                    <td class="text-right">{{ $h->dr ? money($h->dr) : '' }}</td><td class="text-right">{{ $h->cr ? money($h->cr) : '' }}</td>
                </tr>@empty<tr><td colspan="5" class="text-center text-muted py-6">{{ __('No records found.') }}</td></tr>@endforelse</tbody>
                <tfoot><tr class="font-semibold"><td colspan="3" class="text-right">{{ __('Total') }}</td><td class="text-right">{{ money($dr) }}</td><td class="text-right">{{ money($cr) }}</td></tr></tfoot>
            </table></div>
            @if(abs($dr - $cr) > 0.01)<p class="text-red-600 text-sm mt-2">{{ __('Debit and credit totals differ by :d.', ['d' => money($dr - $cr)]) }}</p>@endif
        </div>
    </div>
</x-app-layout>
