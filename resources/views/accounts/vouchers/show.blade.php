<x-app-layout :title="$v->voucher_no">
    <x-page-header :title="label($v->type).' '.__('Voucher').' '.$v->voucher_no" icon="file" :subtitle="fdate($v->date)">
        <button onclick="window.print()" class="btn-light"><x-icon name="printer" class="w-4 h-4"/>{{ __('Print') }}</button>
        @if(! $v->ref_type && can('accounts.delete'))
            <form method="post" action="{{ route('vouchers.destroy', $v) }}" onsubmit="return confirm('{{ __('Delete this record?') }}')">@csrf @method('delete')<button class="btn-light text-red-600"><x-icon name="trash" class="w-4 h-4"/>{{ __('Delete') }}</button></form>
        @endif
    </x-page-header>
    <x-print-head :title="label($v->type).' '.__('Voucher').' '.$v->voucher_no" :sub="fdate($v->date)"/>
    <div class="card p-4 mb-4 grid sm:grid-cols-3 gap-3 text-sm">
        <div class="sm:col-span-2"><div class="text-muted">{{ __('Narration') }}</div>{{ $v->narration }}</div>
        <div><div class="text-muted">{{ __('Source') }}</div>{{ $v->ref_type ? label($v->ref_type).' (#'.$v->ref_id.')' : __('Manual') }} @if($v->order) · {{ __('Order') }} {{ $v->order->po_no }}@endif</div>
    </div>
    <div class="card"><div class="table-wrap"><table class="tbl tbl-print">
        <thead><tr><th>{{ __('Code') }}</th><th>{{ __('Account') }}</th><th>{{ __('Note') }}</th><th class="text-right">{{ __('Debit') }}</th><th class="text-right">{{ __('Credit') }}</th></tr></thead>
        <tbody>@foreach($v->lines as $l)<tr>
            <td>{{ $l->accountHead?->code }}</td><td><a class="text-primary" href="{{ route('accounts.ledger', ['account' => $l->account_head_id, 'from' => $v->date->copy()->startOfMonth()->toDateString(), 'to' => $v->date->toDateString()]) }}">{{ $l->accountHead?->name }}</a></td>
            <td>{{ $l->note }}</td><td class="text-right">{{ $l->debit > 0 ? money($l->debit) : '' }}</td><td class="text-right">{{ $l->credit > 0 ? money($l->credit) : '' }}</td>
        </tr>@endforeach</tbody>
        <tfoot><tr class="font-semibold"><td colspan="3" class="text-right">{{ __('Total') }}</td><td class="text-right">{{ money($v->lines->sum('debit')) }}</td><td class="text-right">{{ money($v->lines->sum('credit')) }}</td></tr></tfoot>
    </table></div>
    <p class="px-4 pb-3 text-sm text-muted">{{ __('In words') }}: {{ amount_in_words((float) $v->total) }}</p>
    <div class="hidden print:flex justify-between mt-16 px-4 text-sm"><span>{{ __('Prepared by') }}</span><span>{{ __('Checked by') }}</span><span>{{ __('Approved by') }}</span></div>
    </div>
</x-app-layout>
