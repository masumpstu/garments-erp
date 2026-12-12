<x-app-layout :title="__('Final Inspection (AQL)')">
    <x-page-header :title="__('Final Inspection (AQL)')" icon="clipboard" :subtitle="__('Sample size and accept / reject numbers follow ISO 2859-1, level II, single normal sampling. Minor defects are judged at AQL 4.0.')"/>
    @if(can('qc.create'))
    <form method="post" action="{{ route('final-inspections.store') }}" class="card p-4 mb-4" x-data="{ lot: 3000, aql: '2.5', plan: {}, async load() { if (this.lot > 1) this.plan = await (await fetch('{{ route('final-inspections.plan') }}?lot=' + this.lot + '&aql=' + this.aql)).json() } }" x-init="load()">@csrf
        <div class="grid sm:grid-cols-3 lg:grid-cols-6 gap-3 items-end">
            <x-field name="order_id" label="Order" type="select" :options="\App\Support\Options::orders()" required class="lg:col-span-2"/>
            <x-field name="date" label="Date" type="date" :value="today()" required/>
            <div><label class="label">{{ __('Lot qty') }} *</label><input type="number" name="lot_qty" x-model="lot" @change="load()" min="2" class="input" required></div>
            <div><label class="label">AQL ({{ __('major') }})</label><select name="aql" x-model="aql" @change="load()" class="input">@foreach(array_keys(\App\Services\ProductionService::AQL_ACCEPT) as $a)<option value="{{ $a }}">{{ $a }}</option>@endforeach</select></div>
            <div class="text-sm bg-subtle rounded-lg p-2">{{ __('Sample') }}: <b x-text="plan.sample"></b><br>{{ __('Major') }} Ac/Re: <b x-text="plan.accept + ' / ' + plan.reject"></b><br>{{ __('Minor') }} Ac/Re: <b x-text="plan.minor_accept + ' / ' + plan.minor_reject"></b></div>
        </div>
        <div class="grid sm:grid-cols-3 lg:grid-cols-6 gap-3 items-end mt-3">
            <x-field name="found_critical" label="Critical found" type="number" :value="0" required/>
            <x-field name="found_major" label="Major found" type="number" :value="0" required/>
            <x-field name="found_minor" label="Minor found" type="number" :value="0" required/>
            <x-field name="inspector" label="Inspector"/>
            <x-field name="remarks" label="Remarks"/>
            <button class="btn-primary justify-center"><x-icon name="check" class="w-4 h-4"/>{{ __('Judge and save') }}</button>
        </div>
    </form>
    @endif
    <div class="card"><div class="table-wrap"><table class="tbl">
        <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Order') }}</th><th>{{ __('Buyer') }}</th><th class="text-right">{{ __('Lot') }}</th><th class="text-right">AQL</th><th class="text-right">{{ __('Sample') }}</th><th class="text-right">{{ __('Crit / Maj / Min') }}</th><th>{{ __('Result') }}</th></tr></thead>
        <tbody>@forelse($rows as $f)<tr>
            <td><a class="text-primary" href="{{ route('final-inspections.show', $f) }}">{{ fdate($f->date) }}</a></td><td>{{ $f->order?->po_no }}</td><td>{{ $f->order?->buyer?->name }}</td><td class="text-right">{{ n($f->lot_qty) }}</td><td class="text-right">{{ $f->aql }}</td><td class="text-right">{{ n($f->sample_size) }}</td>
            <td class="text-right">{{ n($f->found_critical) }} / {{ n($f->found_major) }} / {{ n($f->found_minor) }}</td><td><span class="badge {{ $f->result === 'pass' ? 'badge-green' : 'badge-red' }}">{{ label($f->result) }}</span></td>
        </tr>@empty<tr><td colspan="8" class="text-center text-muted py-8">{{ __('No records found.') }}</td></tr>@endforelse</tbody>
    </table></div><div class="p-3">{{ $rows->links() }}</div></div>
</x-app-layout>
