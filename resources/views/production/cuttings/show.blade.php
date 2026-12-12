<x-app-layout :title="$c->cutting_no">
    <x-page-header :title="__('Cutting').' '.$c->cutting_no" icon="scissors" :subtitle="$c->order?->po_no.' · '.$c->color.' · '.__('Lay').' '.n($c->lay_no).' · '.fdate($c->date)">
        <a href="{{ route('cuttings.cards', $c) }}" target="_blank" class="btn-primary"><x-icon name="printer" class="w-4 h-4"/>{{ __('Print bundle cards') }}</a>
        @if(can('production.delete'))<form method="post" action="{{ route('cuttings.destroy', $c) }}" onsubmit="return confirm('{{ __('Delete?') }}')">@csrf @method('delete')<button class="btn-light"><x-icon name="trash" class="w-4 h-4"/></button></form>@endif
    </x-page-header>
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-4">
        <x-stat :label="__('Pcs in lay')" :value="n($c->total_qty)" icon="scissors"/>
        <x-stat :label="__('Bundles')" :value="n($c->bundles->count())" icon="layers" :hint="__(':n in sewing', ['n' => n($c->bundles->where('status', '!=', 'cut')->count())])"/>
        <x-stat :label="__('Cut so far for order')" :value="n($cut)" icon="shirt" :hint="__('of').' '.n($c->order?->quantity)"/>
        <x-stat :label="__('Plies')" :value="n($c->plies)" icon="list" :hint="collect($c->ratio)->map(fn ($r, $s) => $s.':'.$r)->join(' ')"/>
    </div>
    <div class="card"><div class="table-wrap"><table class="tbl">
        <thead><tr><th>{{ __('Bundle') }}</th><th>{{ __('Size') }}</th><th>{{ __('Color') }}</th><th class="text-right">{{ __('Qty') }}</th><th>{{ __('Status') }}</th></tr></thead>
        <tbody>@foreach($c->bundles as $b)<tr><td class="font-mono">{{ $b->bundle_no }}</td><td>{{ $b->size }}</td><td>{{ $b->color }}</td><td class="text-right">{{ n($b->qty) }}</td><td><x-status :value="$b->status"/></td></tr>@endforeach</tbody>
    </table></div></div>
</x-app-layout>
