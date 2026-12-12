<x-app-layout :title="__('LC & Shipment Status')">
    <x-page-header :title="__('LC & Shipment Status')" icon="ship" :subtitle="__('Export LC value against invoices, and every planned shipment.')">
        @if(can('commercial.create'))<a href="{{ route('res.create', 'commercial-invoices') }}" class="btn-primary"><x-icon name="plus" class="w-4 h-4"/>{{ __('New commercial invoice') }}</a>@endif
    </x-page-header>
    <div class="grid sm:grid-cols-4 gap-4 mb-4">
        <x-stat :label="__('Open LC value')" :value="'$ '.n($lcs->where('status', '!=', 'closed')->sum('value'))" icon="file" tone="blue"/>
        <x-stat :label="__('Invoiced against LC')" :value="'$ '.n($lcs->sum('invoiced'))" icon="banknote" tone="green"/>
        <x-stat :label="__('Shipments planned')" :value="n($shipments->whereNull('ex_factory_date')->count())" icon="ship" tone="amber"/>
        <x-stat :label="__('Shipments overdue')" :value="n($late->count())" icon="alert" :tone="$late->count() ? 'red' : 'green'"/>
    </div>
    <div class="card mb-4">
        <div class="p-3 border-b border-line font-semibold">{{ __('Export LC') }}</div>
        <div class="table-wrap"><table class="tbl">
            <thead><tr><th>{{ __('LC no.') }}</th><th>{{ __('Buyer') }}</th><th>{{ __('Bank') }}</th><th>{{ __('Last shipment') }}</th><th>{{ __('Expiry') }}</th><th class="text-right">{{ __('Value') }}</th><th class="text-right">{{ __('Invoiced') }}</th><th class="text-right">{{ __('Balance') }}</th><th>{{ __('Status') }}</th></tr></thead>
            <tbody>@forelse($lcs as $lc)<tr>
                <td class="font-medium">{{ $lc->lc_no }}</td><td>{{ $lc->buyer?->name }}</td><td>{{ $lc->bank }}</td><td>{{ fdate($lc->last_shipment_date) }}</td>
                <td>{{ fdate($lc->expiry_date) }} @if($lc->days_left !== null && $lc->days_left <= 30 && $lc->status !== 'closed')<span class="badge {{ $lc->days_left < 0 ? 'badge-red' : 'badge-amber' }}">{{ $lc->days_left < 0 ? __('expired') : __(':n days left', ['n' => n($lc->days_left)]) }}</span>@endif</td>
                <td class="text-right">{{ $lc->currency }} {{ money($lc->value) }}</td><td class="text-right">{{ money($lc->invoiced) }}</td><td class="text-right font-medium">{{ money($lc->balance) }}</td><td><x-status :value="$lc->status"/></td>
            </tr>@empty<tr><td colspan="9" class="text-center text-muted py-6">{{ __('No records found.') }}</td></tr>@endforelse</tbody>
        </table></div>
    </div>
    <div class="card">
        <div class="p-3 border-b border-line font-semibold">{{ __('Shipment Schedule') }}</div>
        <div class="table-wrap"><table class="tbl">
            <thead><tr><th>{{ __('Order') }}</th><th>{{ __('Buyer') }}</th><th>{{ __('Planned ex-factory') }}</th><th>{{ __('Actual ex-factory') }}</th><th>{{ __('Mode') }}</th><th class="text-right">{{ __('Quantity') }}</th><th>{{ __('Invoice') }}</th><th>{{ __('Status') }}</th></tr></thead>
            <tbody>@forelse($shipments as $s)<tr class="{{ $late->contains($s) ? 'bg-red-50 dark:bg-red-950/30' : '' }}">
                <td><a class="text-primary" href="{{ route('orders.show', $s->order_id) }}">{{ $s->order?->po_no }}</a></td><td>{{ $s->order?->buyer?->name }}</td><td>{{ fdate($s->planned_date) }}</td><td>{{ fdate($s->ex_factory_date) ?: '—' }}</td>
                <td>{{ label($s->mode) }}</td><td class="text-right">{{ n($s->quantity) }}</td>
                <td>@if($s->commercialInvoice)<a class="text-primary" target="_blank" href="{{ route('commercial.invoice', $s->commercial_invoice_id) }}">{{ $s->commercialInvoice->invoice_no }}</a>@else — @endif</td><td><x-status :value="$s->status"/></td>
            </tr>@empty<tr><td colspan="8" class="text-center text-muted py-6">{{ __('No records found.') }}</td></tr>@endforelse</tbody>
        </table></div>
    </div>
</x-app-layout>
