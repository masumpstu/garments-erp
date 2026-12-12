<x-app-layout :title="__('Ledger')">
    <x-page-header :title="__('Ledger')" icon="book" :subtitle="$head ? $head->code.' — '.$head->name : ''">
        <a href="{{ request()->fullUrlWithQuery(['export' => 'xlsx']) }}" class="btn-light"><x-icon name="download" class="w-4 h-4"/>Excel</a>
        <button onclick="window.print()" class="btn-primary"><x-icon name="printer" class="w-4 h-4"/>{{ __('Print') }}</button>
    </x-page-header>
    <div class="card">
        <form class="p-3 border-b border-line flex flex-wrap gap-2 no-print">
            <select name="account" class="input w-72">@foreach($heads as $h)<option value="{{ $h->id }}" @selected($head?->id == $h->id)>{{ $h->code }} — {{ $h->name }}</option>@endforeach</select>
            <input type="date" name="from" value="{{ $from }}" class="input w-auto"><input type="date" name="to" value="{{ $to }}" class="input w-auto">
            <button class="btn-light">{{ __('Show') }}</button>
        </form>
        <div class="p-3">
            <x-print-head :title="__('Ledger').': '.($head?->code.' '.$head?->name)" :sub="fdate($from).' — '.fdate($to)"/>
            <div class="table-wrap"><table class="tbl tbl-print">
                <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Voucher') }}</th><th>{{ __('Narration') }}</th><th class="text-right">{{ __('Debit') }}</th><th class="text-right">{{ __('Credit') }}</th><th class="text-right">{{ __('Balance') }}</th></tr></thead>
                <tbody>
                    <tr class="font-medium bg-cream/50"><td colspan="5">{{ __('Opening balance') }}</td><td class="text-right">{{ money($opening) }}</td></tr>
                    @forelse($rows as $l)<tr>
                        <td>{{ fdate($l->date) }}</td><td><a class="text-primary" href="{{ route('vouchers.show', $l->vid) }}">{{ $l->voucher_no }}</a></td><td>{{ $l->narration }} @if($l->note)<span class="text-muted">· {{ $l->note }}</span>@endif</td>
                        <td class="text-right">{{ $l->debit > 0 ? money($l->debit) : '' }}</td><td class="text-right">{{ $l->credit > 0 ? money($l->credit) : '' }}</td><td class="text-right">{{ money($l->balance) }}</td>
                    </tr>@empty<tr><td colspan="6" class="text-center text-muted py-6">{{ __('No transactions in this period.') }}</td></tr>@endforelse
                </tbody>
                <tfoot><tr class="font-semibold"><td colspan="3" class="text-right">{{ __('Period total') }} / {{ __('Closing balance') }}</td><td class="text-right">{{ money($rows->sum('debit')) }}</td><td class="text-right">{{ money($rows->sum('credit')) }}</td><td class="text-right">{{ money($closing) }}</td></tr></tfoot>
            </table></div>
            <p class="text-xs text-muted mt-2">{{ __('Balances are shown on the natural side: debit for assets and expenses, credit for liabilities, equity and income.') }}</p>
        </div>
    </div>
</x-app-layout>
