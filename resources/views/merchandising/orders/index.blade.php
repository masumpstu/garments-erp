<x-app-layout :title="__('Orders')">
    <x-page-header :title="__('Orders')" icon="shirt" :subtitle="n($sum->c).' '.__('orders').' · '.n($sum->q).' '.__('pcs').' · '.__('Value').' $'.number_format((float) $sum->v)">
        <a href="{{ request()->fullUrlWithQuery(['export' => 'xlsx']) }}" class="btn-light"><x-icon name="download" class="w-4 h-4"/>Excel</a>
        @if(can('merchandising.create'))<a href="{{ route('orders.create') }}" class="btn-primary"><x-icon name="plus" class="w-4 h-4"/>{{ __('New order') }}</a>@endif
    </x-page-header>
    <div class="card">
        <form class="p-3 flex flex-wrap gap-2 border-b border-line">
            <select name="buyer_id" class="input w-auto" onchange="this.form.submit()"><option value="">{{ __('Buyer') }}: {{ __('All') }}</option>@foreach(\App\Support\Options::buyers() as $k => $v)<option value="{{ $k }}" @selected(request('buyer_id') == $k)>{{ $v }}</option>@endforeach</select>
            <select name="status" class="input w-auto" onchange="this.form.submit()"><option value="">{{ __('Running orders') }}</option>@foreach(\App\Http\Controllers\Merchandising\OrderController::STATUSES as $s)<option value="{{ $s }}" @selected(request('status') == $s)>{{ label($s) }}</option>@endforeach</select>
            <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('PO / style no.') }}" class="input w-auto">
        </form>
        <div class="table-wrap"><table class="tbl">
            <thead><tr><th></th><th>{{ __('PO') }}</th><th>{{ __('Style') }}</th><th>{{ __('Buyer') }}</th><th class="text-right">{{ __('Qty') }}</th><th class="text-right">FOB</th><th class="text-right">{{ __('Value') }}</th><th>{{ __('Shipment') }}</th><th>{{ __('TNA') }}</th><th>{{ __('Status') }}</th></tr></thead>
            <tbody>@forelse($orders as $o)
                @php $left = \App\Services\MerchandisingService::daysLeft($o); @endphp
                <tr>
                    <td>@if($o->style?->image)<img src="{{ asset('storage/'.$o->style->image) }}" class="h-10 w-10 rounded-lg object-cover border border-line">@else<div class="h-10 w-10 rounded-lg bg-subtle grid place-items-center"><x-icon name="shirt" class="w-5 h-5 text-muted"/></div>@endif</td>
                    <td><a class="text-primary font-medium" href="{{ route('orders.show', $o) }}">{{ $o->po_no }}</a></td>
                    <td>{{ $o->style?->style_no }}<div class="text-xs text-muted">{{ $o->style?->description }}</div></td>
                    <td>{{ $o->buyer?->name }}</td><td class="text-right">{{ n($o->quantity) }}</td><td class="text-right">{{ $o->currency }} {{ n($o->fob, 2) }}</td><td class="text-right">{{ number_format($o->quantity * $o->fob) }}</td>
                    <td>{{ fdate($o->shipment_date) }}<div class="text-xs {{ $left < 0 ? 'text-red-600' : ($left <= 14 ? 'text-amber-600' : 'text-muted') }}">{{ $left >= 0 ? __(':n days left', ['n' => n($left)]) : __(':n days late', ['n' => n(-$left)]) }}</div></td>
                    <td>@if($o->delayed_count)<span class="badge badge-red">{{ __(':n delayed', ['n' => n($o->delayed_count)]) }}</span>@else<span class="badge badge-green">{{ __('On track') }}</span>@endif</td>
                    <td><x-status :value="$o->status"/></td>
                </tr>
            @empty<tr><td colspan="10" class="text-center text-muted py-8">{{ __('No records found.') }}</td></tr>@endforelse</tbody>
        </table></div><div class="p-3">{{ $orders->links() }}</div>
    </div>
</x-app-layout>
