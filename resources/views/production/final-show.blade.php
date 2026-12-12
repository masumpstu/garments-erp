<x-app-layout :title="__('Final inspection')">
    <x-page-header :title="__('Final inspection report')" icon="clipboard" :subtitle="$f->order?->po_no.' · '.fdate($f->date)">
        <button onclick="window.print()" class="btn-light"><x-icon name="printer" class="w-4 h-4"/>{{ __('Print') }}</button>
    </x-page-header>
    <x-print-head :title="__('Final inspection report')"/>
    <div class="card p-6 max-w-3xl">
        <div class="flex items-center justify-between mb-4"><div class="text-lg font-semibold">{{ $f->order?->buyer?->name }} · {{ $f->order?->style?->style_no }}</div>
            <span class="text-2xl font-bold px-4 py-1 rounded-lg {{ $f->result === 'pass' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-700' }}">{{ mb_strtoupper(label($f->result)) }}</span></div>
        <table class="tbl"><tbody>
            <tr><th>{{ __('Order') }}</th><td>{{ $f->order?->po_no }}</td><th>{{ __('Lot qty') }}</th><td>{{ n($f->lot_qty) }}</td></tr>
            <tr><th>AQL</th><td>{{ $f->aql }} ({{ __('major') }}) · 4.0 ({{ __('minor') }})</td><th>{{ __('Sample size') }}</th><td>{{ n($f->sample_size) }}</td></tr>
            <tr><th>{{ __('Critical') }}</th><td>{{ n($f->found_critical) }} <span class="text-muted text-xs">(Ac 0)</span></td><th>{{ __('Major') }}</th><td>{{ n($f->found_major) }} <span class="text-muted text-xs">(Ac {{ $f->accept_no }} / Re {{ $f->reject_no }})</span></td></tr>
            <tr><th>{{ __('Minor') }}</th><td>{{ n($f->found_minor) }} <span class="text-muted text-xs">(Ac {{ $plan['minor_accept'] }} / Re {{ $plan['minor_reject'] }})</span></td><th>{{ __('Inspector') }}</th><td>{{ $f->inspector }}</td></tr>
        </tbody></table>
        @if($f->remarks)<p class="mt-4 text-sm">{{ $f->remarks }}</p>@endif
        <table class="hidden print:table w-full mt-16 text-sm text-center"><tr><td>{{ __('QC inspector') }}</td><td>{{ __('QA manager') }}</td><td>{{ __('Buyer representative') }}</td></tr></table>
    </div>
</x-app-layout>
