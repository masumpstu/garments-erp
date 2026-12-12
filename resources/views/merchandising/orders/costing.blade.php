<x-app-layout :title="__('Pre-costing').' '.$order->po_no">
    <x-page-header :title="__('Pre-costing').' — '.$order->po_no" icon="calculator" :subtitle="$order->style?->label.' · FOB '.$order->currency.' '.n($order->fob, 4).' / pc · '.n($order->quantity).' pcs'"/>
    <form method="post" action="{{ route('orders.costing.save', $order) }}" x-data="costing(@js(['fabrics' => array_values($c->fabrics ?? []), 'trims' => array_values($c->trims ?? []), 'cm' => (float) $c->cm_per_dozen, 'wash' => (float) $c->wash_per_dozen, 'print' => (float) $c->print_per_dozen, 'emb' => (float) $c->embroidery_per_dozen, 'oth' => (float) $c->others_per_dozen, 'com' => (float) $c->commercial_pct, 'cms' => (float) $c->commission_pct, 'fob' => (float) $order->fob]))" class="space-y-4">@csrf
        <datalist id="items">@foreach($items as $i)<option value="{{ $i->name }}">@endforeach</datalist>
        @foreach(['fabrics' => 'Fabric', 'trims' => 'Trims & accessories'] as $grp => $title)
        <div class="card">
            <div class="p-3 flex items-center border-b border-line"><div class="font-semibold flex-1">{{ __($title) }} <span class="text-xs text-muted font-normal">({{ __('per dozen') }})</span></div><button type="button" class="btn-light btn-sm" @click="{{ $grp }}.push({ description: '', uom: '{{ $grp === 'fabrics' ? 'kg' : 'pcs' }}', consumption: 0, wastage: {{ $grp === 'fabrics' ? 5 : 3 }}, rate: 0 })"><x-icon name="plus" class="w-3.5 h-3.5"/>{{ __('Add line') }}</button></div>
            <div class="table-wrap"><table class="tbl text-sm">
                <thead><tr><th>{{ __('Description') }}</th><th>{{ __('Unit') }}</th><th>{{ __('Consumption / dz') }}</th><th>{{ __('Wastage %') }}</th><th>{{ __('Rate') }}</th><th class="text-right">{{ __('Cost / dz') }}</th><th></th></tr></thead>
                <tbody><template x-for="(l, i) in {{ $grp }}" :key="i"><tr>
                    <td><input list="items" class="input py-1" :name="'{{ $grp }}[' + i + '][description]'" x-model="l.description"></td>
                    <td><input class="input py-1 w-20" :name="'{{ $grp }}[' + i + '][uom]'" x-model="l.uom"></td>
                    <td><input type="number" step="0.0001" class="input py-1 w-28" :name="'{{ $grp }}[' + i + '][consumption]'" x-model.number="l.consumption"></td>
                    <td><input type="number" step="0.01" class="input py-1 w-20" :name="'{{ $grp }}[' + i + '][wastage]'" x-model.number="l.wastage"></td>
                    <td><input type="number" step="0.0001" class="input py-1 w-28" :name="'{{ $grp }}[' + i + '][rate]'" x-model.number="l.rate"></td>
                    <td class="text-right" x-text="line(l).toFixed(3)"></td>
                    <td><button type="button" class="text-red-600" @click="{{ $grp }}.splice(i, 1)">×</button></td>
                </tr></template></tbody>
                <tfoot><tr class="font-semibold"><td colspan="5">{{ __('Total') }}</td><td class="text-right" x-text="sum({{ $grp }}).toFixed(3)"></td><td></td></tr></tfoot>
            </table></div>
        </div>
        @endforeach
        <div class="grid lg:grid-cols-2 gap-4">
            <div class="card card-pad grid grid-cols-2 gap-3">
                <div class="col-span-2 font-semibold">{{ __('Processing & other costs (per dozen)') }}</div>
                @foreach(['cm' => ['cm_per_dozen', 'CM (cost of making)'], 'wash' => ['wash_per_dozen', 'Wash'], 'print' => ['print_per_dozen', 'Print'], 'emb' => ['embroidery_per_dozen', 'Embroidery'], 'oth' => ['others_per_dozen', 'Others (test, courier...)']] as $k => [$f, $l])
                    <div><label class="label">{{ __($l) }}</label><input type="number" step="0.0001" name="{{ $f }}" x-model.number="{{ $k }}" class="input"></div>
                @endforeach
                <div><label class="label">{{ __('Commercial % of FOB') }}</label><input type="number" step="0.01" name="commercial_pct" x-model.number="com" class="input"></div>
                <div><label class="label">{{ __('Commission % of FOB') }}</label><input type="number" step="0.01" name="commission_pct" x-model.number="cms" class="input"></div>
            </div>
            <div class="card card-pad text-sm space-y-1.5">
                <div class="font-semibold mb-2">{{ __('Summary (per dozen)') }}</div>
                <div class="flex justify-between"><span>{{ __('Fabric') }}</span><span x-text="sum(fabrics).toFixed(2)"></span></div>
                <div class="flex justify-between"><span>{{ __('Trims & accessories') }}</span><span x-text="sum(trims).toFixed(2)"></span></div>
                <div class="flex justify-between"><span>{{ __('CM + wash/print/embroidery') }}</span><span x-text="proc().toFixed(2)"></span></div>
                <div class="flex justify-between"><span>{{ __('Commercial + commission') }}</span><span x-text="(fobDz() * (com + cms) / 100).toFixed(2)"></span></div>
                <div class="flex justify-between font-semibold border-t border-line pt-1.5"><span>{{ __('Total cost') }}</span><span x-text="total().toFixed(2)"></span></div>
                <div class="flex justify-between"><span>FOB / {{ __('dozen') }}</span><span x-text="fobDz().toFixed(2)"></span></div>
                <div class="flex justify-between text-lg font-bold" :class="fobDz() - total() < 0 ? 'text-red-600' : 'text-green-700'"><span>{{ __('Margin') }}</span><span x-text="(fobDz() - total()).toFixed(2) + ' (' + (fobDz() ? ((fobDz() - total()) / fobDz() * 100).toFixed(2) : 0) + '%)'"></span></div>
                <label class="inline-flex items-center gap-2 pt-2"><input type="checkbox" name="make_bom" value="1" checked> {{ __('Build the BOM from this costing') }}</label>
                <div class="pt-2 flex gap-2"><button class="btn-primary">{{ __('Save costing') }}</button><a href="{{ route('orders.show', [$order, 'tab' => 'costing']) }}" class="btn-light">{{ __('Cancel') }}</a></div>
            </div>
        </div>
    </form>
    <script>
        function costing(d) {
            return { ...d,
                line(l) { return (+l.consumption || 0) * (1 + (+l.wastage || 0) / 100) * (+l.rate || 0); },
                sum(a) { return a.reduce((t, l) => t + this.line(l), 0); },
                proc() { return (+this.cm || 0) + (+this.wash || 0) + (+this.print || 0) + (+this.emb || 0) + (+this.oth || 0); },
                fobDz() { return (+this.fob || 0) * 12; },
                total() { return this.sum(this.fabrics) + this.sum(this.trims) + this.proc() + this.fobDz() * ((+this.com || 0) + (+this.cms || 0)) / 100; },
            };
        }
    </script>
</x-app-layout>
