{{-- Line repeater. $lines: array of rows; $cols: extra columns among qty, rate, remarks, rolls; $items: Item collection --}}
@php
    $cols = $cols ?? ['qty'];
    $itemJs = $items->map(fn ($i) => ['id' => $i->id, 'name' => $i->name.($i->code ? ' ('.$i->code.')' : ''), 'uom' => $i->uom, 'cat' => $i->category])->values();
    $rows = old('lines', $lines);
@endphp
<div x-data="{ lines: @js(array_values($rows)), items: @js($itemJs),
        uom(id) { return (this.items.find(i => i.id == id) || {}).uom || '' },
        add() { this.lines.push({ item_id: '', qty: '', rate: '', remarks: '', rolls: '', po_line_id: '' }) },
        total() { return this.lines.reduce((s, l) => s + (parseFloat(l.qty) || 0) * (parseFloat(l.rate) || 0), 0) } }" class="card">
    <div class="p-3 border-b border-line flex items-center justify-between">
        <h3 class="font-semibold">{{ __('Items') }}</h3>
        <button type="button" class="btn-light" @click="add()"><x-icon name="plus" class="w-4 h-4"/>{{ __('Add line') }}</button>
    </div>
    @error('lines')<p class="text-sm text-red-600 px-3 pt-2">{{ $message }}</p>@enderror
    <div class="table-wrap"><table class="tbl">
        <thead><tr><th class="w-8">#</th><th>{{ __('Item') }}</th>
            @if(in_array('rolls', $cols))<th class="w-24">{{ __('Rolls') }}</th>@endif
            <th class="w-32 text-right">{{ __('Qty') }}</th><th class="w-16">{{ __('Unit') }}</th>
            @if(in_array('rate', $cols))<th class="w-32 text-right">{{ __('Rate') }}</th><th class="w-32 text-right">{{ __('Amount') }}</th>@endif
            @if(in_array('remarks', $cols))<th>{{ __('Remarks') }}</th>@endif
            <th class="w-10"></th></tr></thead>
        <tbody>
            <template x-for="(l, i) in lines" :key="i">
                <tr>
                    <td class="text-muted" x-text="i + 1"></td>
                    <td>
                        <input type="hidden" :name="`lines[${i}][po_line_id]`" :value="l.po_line_id || ''">
                        <select class="input" :name="`lines[${i}][item_id]`" x-model="l.item_id" required>
                            <option value="">— {{ __('Select') }} —</option>
                            <template x-for="it in items" :key="it.id"><option :value="it.id" x-text="it.name" :selected="it.id == l.item_id"></option></template>
                        </select>
                    </td>
                    @if(in_array('rolls', $cols))<td><input type="number" min="0" class="input" :name="`lines[${i}][rolls]`" x-model="l.rolls"></td>@endif
                    <td><input type="number" step="0.01" min="0.01" class="input text-right" :name="`lines[${i}][qty]`" x-model="l.qty" required></td>
                    <td class="text-muted text-xs" x-text="uom(l.item_id)"></td>
                    @if(in_array('rate', $cols))
                        <td><input type="number" step="0.0001" min="0" class="input text-right" :name="`lines[${i}][rate]`" x-model="l.rate" {{ in_array('rate_required', $cols) ? 'required' : '' }}></td>
                        <td class="text-right font-medium" x-text="((parseFloat(l.qty) || 0) * (parseFloat(l.rate) || 0)).toLocaleString(undefined, { maximumFractionDigits: 2 })"></td>
                    @endif
                    @if(in_array('remarks', $cols))<td><input class="input" :name="`lines[${i}][remarks]`" x-model="l.remarks"></td>@endif
                    <td><button type="button" class="text-red-600 p-1" @click="lines.splice(i, 1)" x-show="lines.length > 1"><x-icon name="trash" class="w-4 h-4"/></button></td>
                </tr>
            </template>
        </tbody>
        @if(in_array('rate', $cols))
            <tfoot><tr class="font-semibold"><td colspan="{{ in_array('rolls', $cols) ? 6 : 5 }}" class="text-right">{{ __('Total') }}</td><td class="text-right" x-text="total().toLocaleString(undefined, { maximumFractionDigits: 2 })"></td><td colspan="2"></td></tr></tfoot>
        @endif
    </table></div>
</div>
