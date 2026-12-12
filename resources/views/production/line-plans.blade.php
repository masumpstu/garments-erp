<x-app-layout :title="__('Line Plan')">
    <x-page-header :title="__('Line Plan')" icon="target" :subtitle="__('Hourly target = operators × 60 ÷ SMV × :e% (change the efficiency in Settings). Leave the target blank to use it.', ['e' => n(setting('line_target_efficiency', 65))])">
        <form class="flex gap-2"><input type="date" name="date" value="{{ $date->toDateString() }}" class="input w-auto" onchange="this.form.submit()"></form>
        @if(can('production.create') && $plans->isEmpty())<form method="post" action="{{ route('line-plans.copy') }}">@csrf<input type="hidden" name="date" value="{{ $date->toDateString() }}"><button class="btn-light"><x-icon name="refresh" class="w-4 h-4"/>{{ __('Copy last plan') }}</button></form>@endif
    </x-page-header>
    <form method="post" action="{{ route('line-plans.save') }}">@csrf <input type="hidden" name="date" value="{{ $date->toDateString() }}">
        <div class="card"><div class="table-wrap"><table class="tbl">
            <thead><tr><th>{{ __('Line') }}</th><th>{{ __('Order') }}</th><th class="w-24">{{ __('Operators') }}</th><th class="w-24">{{ __('Helpers') }}</th><th class="w-24">{{ __('Hours') }}</th><th class="w-24">SMV</th><th class="w-28">{{ __('Target / hr') }}</th><th class="text-right">{{ __('Day target') }}</th></tr></thead>
            <tbody>@foreach($lines as $l) @php $p = $plans[$l->id] ?? null; @endphp
                <tr x-data="{ op: {{ (int) ($p->operators ?? $l->capacity_operators ?? 0) }}, smv: {{ (float) ($p->smv ?? 0) }}, hrs: {{ (float) ($p->working_hours ?? 10) }}, t: '{{ $p->hourly_target ?? '' }}', eff: {{ (float) setting('line_target_efficiency', 65) }},
                        smvs: @js($orders->mapWithKeys(fn ($o) => [$o->id => (float) $o->style?->smv])),
                        get auto() { return this.smv > 0 ? Math.floor(this.op * 60 / this.smv * this.eff / 100) : 0 } }">
                    <td class="font-medium">{{ $l->name }}<div class="text-xs text-muted">{{ $l->unit?->name }}</div></td>
                    <td><select name="plans[{{ $l->id }}][order_id]" class="input" @change="smv = smvs[$event.target.value] || smv"><option value="">— {{ __('Idle') }} —</option>@foreach($orders as $o)<option value="{{ $o->id }}" @selected($p?->order_id == $o->id)>{{ $o->po_no }} · {{ $o->style?->style_no }}</option>@endforeach</select></td>
                    <td><input type="number" min="0" name="plans[{{ $l->id }}][operators]" x-model.number="op" class="input"></td>
                    <td><input type="number" min="0" name="plans[{{ $l->id }}][helpers]" value="{{ $p->helpers ?? 6 }}" class="input"></td>
                    <td><input type="number" step="0.5" min="0" name="plans[{{ $l->id }}][working_hours]" x-model.number="hrs" class="input"></td>
                    <td><input type="number" step="0.01" min="0" name="plans[{{ $l->id }}][smv]" x-model.number="smv" class="input"></td>
                    <td><input type="number" min="0" name="plans[{{ $l->id }}][hourly_target]" x-model="t" :placeholder="auto" class="input"></td>
                    <td class="text-right font-medium" x-text="window.bnDigits(String(Math.round((parseInt(t) || auto) * hrs)))"></td>
                </tr>
            @endforeach</tbody>
        </table></div></div>
        @if(can('production.create'))<div class="flex justify-end mt-3"><button class="btn-primary"><x-icon name="check" class="w-4 h-4"/>{{ __('Save plan') }}</button></div>@endif
    </form>
</x-app-layout>
