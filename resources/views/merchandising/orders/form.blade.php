<x-app-layout :title="$order->exists ? __('Edit order') : __('New order')">
    <x-page-header :title="$order->exists ? __('Edit order').' '.$order->po_no : __('New order')" icon="shirt"/>
    <form method="post" action="{{ $order->exists ? route('orders.update', $order) : route('orders.store') }}" class="space-y-4"
          x-data="orderMatrix(@js($matrix))" @submit="sync()">
        @csrf @if($order->exists) @method('put') @endif
        <div class="card card-pad grid md:grid-cols-4 gap-3">
            <x-field name="style_id" type="select" label="Style" :options="collect(\App\Models\Style::with('buyer')->orderBy('style_no')->get())->mapWithKeys(fn($s) => [$s->id => $s->label.' ('.$s->buyer?->name.')'])->all()" :value="$order->style_id" required searchable class="md:col-span-2"/>
            <x-field name="po_no" label="PO no." :value="$order->po_no" required/>
            <x-field name="status" type="select" label="Status" :options="collect(\App\Http\Controllers\Merchandising\OrderController::STATUSES)->mapWithKeys(fn($s) => [$s => label($s)])->all()" :value="$order->status" :empty="false"/>
            <x-field name="order_date" type="date" label="Order date" :value="$order->order_date" required/>
            <x-field name="shipment_date" type="date" label="Shipment date" :value="$order->shipment_date" required/>
            <x-field name="fob" type="number" step="0.0001" label="FOB per piece" :value="$order->fob" required/>
            <x-field name="currency" type="select" label="Currency" :options="['USD' => 'USD', 'EUR' => 'EUR', 'GBP' => 'GBP', 'BDT' => 'BDT']" :value="$order->currency" :empty="false"/>
            <x-field name="tna_template_id" type="select" label="TNA template" :options="\App\Models\TnaTemplate::pluck('name', 'id')->all()" :value="$order->tna_template_id ?? \App\Models\TnaTemplate::value('id')"/>
            <x-field name="remarks" type="textarea" label="Remarks" :value="$order->remarks" class="md:col-span-3"/>
            <p class="text-xs text-muted md:col-span-4">{{ __('Need a new style? Add it under Styles first (with its picture).') }} <a href="{{ route('res.create', 'styles') }}" class="text-primary" target="_blank">{{ __('Add style') }}</a></p>
        </div>

        <div class="card card-pad">
            <div class="flex flex-wrap items-center gap-2 mb-3">
                <div class="font-semibold flex-1">{{ __('Color × size quantity') }}</div>
                <input type="text" x-model="newColor" @keydown.enter.prevent="addColor()" placeholder="{{ __('Add color') }}" class="input w-40 py-1.5"><button type="button" class="btn-light btn-sm" @click="addColor()">+ {{ __('Color') }}</button>
                <input type="text" x-model="newSize" @keydown.enter.prevent="addSize()" placeholder="{{ __('Add size') }}" class="input w-28 py-1.5"><button type="button" class="btn-light btn-sm" @click="addSize()">+ {{ __('Size') }}</button>
                <button type="button" class="btn-light btn-sm" @click="['S','M','L','XL','XXL'].forEach(s => { newSize = s; addSize(); })">S–XXL</button>
            </div>
            @error('breakdown')<div class="text-red-600 text-sm mb-2">{{ $message }}</div>@enderror
            <div class="table-wrap"><table class="tbl text-sm">
                <thead><tr><th>{{ __('Color') }} \ {{ __('Size') }}</th><template x-for="s in sizes" :key="s"><th class="text-center"><span x-text="s"></span> <button type="button" class="text-red-500 text-xs" @click="removeSize(s)">×</button></th></template><th class="text-right">{{ __('Total') }}</th></tr></thead>
                <tbody>
                    <template x-for="c in colors" :key="c"><tr>
                        <td class="font-medium whitespace-nowrap"><span x-text="c"></span> <button type="button" class="text-red-500 text-xs" @click="removeColor(c)">×</button></td>
                        <template x-for="s in sizes" :key="c + s"><td><input type="number" min="0" class="input py-1 w-20 text-right" :value="q[c + '|' + s] || ''" @input="q[c + '|' + s] = parseInt($event.target.value) || 0"></td></template>
                        <td class="text-right font-semibold" x-text="rowTotal(c)"></td>
                    </tr></template>
                    <tr x-show="!colors.length"><td :colspan="sizes.length + 2" class="text-muted text-center py-4">{{ __('Add colors and sizes to enter the quantity.') }}</td></tr>
                </tbody>
                <tfoot><tr class="font-semibold"><td>{{ __('Total') }}</td><template x-for="s in sizes" :key="'t' + s"><td class="text-right" x-text="colTotal(s)"></td></template><td class="text-right" x-text="grand()"></td></tr></tfoot>
            </table></div>
            <input type="hidden" name="breakdown" x-ref="bd">
        </div>
        <div class="flex gap-2"><button class="btn-primary">{{ __('Save') }}</button><a href="{{ $order->exists ? route('orders.show', $order) : route('orders.index') }}" class="btn-light">{{ __('Cancel') }}</a></div>
    </form>
    <script>
        function orderMatrix(rows) {
            const colors = [...new Set(rows.map(r => r.color))], sizes = [...new Set(rows.map(r => r.size))], q = {};
            rows.forEach(r => q[r.color + '|' + r.size] = r.qty);
            return {
                colors, sizes, q, newColor: '', newSize: '',
                addColor() { const c = this.newColor.trim(); if (c && !this.colors.includes(c)) this.colors.push(c); this.newColor = ''; },
                addSize() { const s = this.newSize.trim(); if (s && !this.sizes.includes(s)) this.sizes.push(s); this.newSize = ''; },
                removeColor(c) { this.colors = this.colors.filter(x => x !== c); },
                removeSize(s) { this.sizes = this.sizes.filter(x => x !== s); },
                rowTotal(c) { return this.sizes.reduce((a, s) => a + (this.q[c + '|' + s] || 0), 0).toLocaleString(); },
                colTotal(s) { return this.colors.reduce((a, c) => a + (this.q[c + '|' + s] || 0), 0).toLocaleString(); },
                grand() { let t = 0; this.colors.forEach(c => this.sizes.forEach(s => t += this.q[c + '|' + s] || 0)); return t.toLocaleString(); },
                sync() { const out = []; this.colors.forEach(c => this.sizes.forEach(s => { if (this.q[c + '|' + s]) out.push({ color: c, size: s, qty: this.q[c + '|' + s] }); })); this.$refs.bd.value = JSON.stringify(out); },
            };
        }
    </script>
</x-app-layout>
