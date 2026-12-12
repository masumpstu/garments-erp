<x-app-layout :title="__('New voucher')">
    <x-page-header :title="__('New voucher')" icon="file" :subtitle="__('Total debit must equal total credit.')"/>
    @php
        $headJs = $heads->map(fn ($h) => ['id' => $h->id, 'name' => $h->code.' — '.$h->name])->values();
        $cash = $heads->firstWhere('system_key', 'cash')?->id;
        $start = old('lines', [['account_head_id' => '', 'debit' => '', 'credit' => '', 'note' => ''], ['account_head_id' => in_array($type, ['payment']) ? $cash : '', 'debit' => '', 'credit' => '', 'note' => '']]);
    @endphp
    <form method="post" action="{{ route('vouchers.store') }}" class="space-y-4">@csrf
        <div class="card p-4 grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <x-field name="type" label="Type" type="select" :options="collect(\App\Services\AccountingService::TYPES)->map(fn ($v) => __($v))->all()" :value="old('type', $type)" :empty="false" required/>
            <x-field name="date" label="Date" type="date" :value="old('date', now()->toDateString())" required/>
            <x-field name="order_id" label="Order (optional)" type="select" :options="\App\Support\Options::orders()" :value="old('order_id')"/>
            <x-field name="narration" label="Narration" :value="old('narration')" required/>
        </div>
        <div class="card" x-data="{ lines: @js(array_values($start)), heads: @js($headJs),
                sum(k) { return this.lines.reduce((s, l) => s + (parseFloat(l[k]) || 0), 0) },
                diff() { return Math.round((this.sum('debit') - this.sum('credit')) * 100) / 100 } }">
            <div class="p-3 border-b border-line flex items-center justify-between">
                <h3 class="font-semibold">{{ __('Entries') }}</h3>
                <button type="button" class="btn-light" @click="lines.push({ account_head_id: '', debit: '', credit: '', note: '' })"><x-icon name="plus" class="w-4 h-4"/>{{ __('Add line') }}</button>
            </div>
            @error('lines')<p class="text-sm text-red-600 px-3 pt-2">{{ $message }}</p>@enderror
            <div class="table-wrap"><table class="tbl">
                <thead><tr><th class="w-8">#</th><th>{{ __('Account') }}</th><th class="w-36 text-right">{{ __('Debit') }}</th><th class="w-36 text-right">{{ __('Credit') }}</th><th>{{ __('Note') }}</th><th class="w-10"></th></tr></thead>
                <tbody><template x-for="(l, i) in lines" :key="i"><tr>
                    <td class="text-muted" x-text="i + 1"></td>
                    <td><select class="input" :name="`lines[${i}][account_head_id]`" x-model="l.account_head_id" required>
                        <option value="">— {{ __('Select') }} —</option>
                        <template x-for="h in heads" :key="h.id"><option :value="h.id" x-text="h.name" :selected="h.id == l.account_head_id"></option></template>
                    </select></td>
                    <td><input type="number" step="0.01" min="0" class="input text-right" :name="`lines[${i}][debit]`" x-model="l.debit" @input="if (l.debit) l.credit = ''"></td>
                    <td><input type="number" step="0.01" min="0" class="input text-right" :name="`lines[${i}][credit]`" x-model="l.credit" @input="if (l.credit) l.debit = ''"></td>
                    <td><input class="input" :name="`lines[${i}][note]`" x-model="l.note"></td>
                    <td><button type="button" class="text-red-600 p-1" @click="lines.splice(i, 1)" x-show="lines.length > 2"><x-icon name="trash" class="w-4 h-4"/></button></td>
                </tr></template></tbody>
                <tfoot><tr class="font-semibold"><td colspan="2" class="text-right">{{ __('Total') }}</td>
                    <td class="text-right" x-text="sum('debit').toLocaleString(undefined, { minimumFractionDigits: 2 })"></td>
                    <td class="text-right" x-text="sum('credit').toLocaleString(undefined, { minimumFractionDigits: 2 })"></td>
                    <td colspan="2"><span x-show="diff() !== 0" class="text-red-600">{{ __('Difference') }}: <span x-text="diff().toLocaleString()"></span></span><span x-show="diff() === 0 && sum('debit') > 0" class="text-green-700">{{ __('Balanced') }}</span></td></tr></tfoot>
            </table></div>
            <div class="p-3 flex justify-end"><button class="btn-primary" :disabled="diff() !== 0 || sum('debit') <= 0"><x-icon name="check" class="w-4 h-4"/>{{ __('Post voucher') }}</button></div>
        </div>
    </form>
</x-app-layout>
