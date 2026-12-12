<x-app-layout :title="__('Wage Grades')">
    <x-page-header :title="__('Wage Grades')" icon="layers" :subtitle="__('Each change is a new version with its own start date. Older months keep using the version that was in force then.')"/>
    <div class="card card-pad mb-4 text-sm bg-amber-50 dark:bg-amber-950/30 border-amber-300">
        {{ __('The gross amounts were entered as given at setup. Fill in the basic, house rent, medical, conveyance and food split from the official wage gazette, then tick "Components verified". Until then the salary split uses the auto-split settings and is marked unverified.') }}
    </div>
    <div class="grid lg:grid-cols-2 gap-4">
    @foreach($grades as $g)
        <div class="card" x-data="{ add: false }">
            <div class="p-4 flex items-center justify-between border-b border-line">
                <div><div class="font-semibold">{{ localized_name($g) }}</div><div class="text-xs text-muted">{{ label($g->category) }}</div></div>
                @if(can('wage_grades.edit'))<button type="button" class="btn-light btn-sm" @click="add = !add"><x-icon name="plus" class="w-3.5 h-3.5"/>{{ __('New version') }}</button>@endif
            </div>
            @if(can('wage_grades.edit'))
            <form x-show="add" x-cloak method="post" action="{{ route('wage-grades.versions.store', $g) }}" class="p-4 grid grid-cols-2 md:grid-cols-4 gap-2 border-b border-line bg-surface-2">@csrf
                @php $cur = $g->versions->first(); @endphp
                <x-field name="effective_from" type="date" label="Effective from" required :value="today()->startOfMonth()"/>
                <x-field name="gross" type="number" step="0.01" label="Gross" required :value="$cur?->gross"/>
                <x-field name="basic" type="number" step="0.01" label="Basic" :value="$cur?->basic"/>
                <x-field name="house_rent_pct" type="number" step="0.01" label="House rent % of basic" :value="$cur?->house_rent_pct ?? 50"/>
                <x-field name="house_rent" type="number" step="0.01" label="House rent" :value="$cur?->house_rent"/>
                <x-field name="medical" type="number" step="0.01" label="Medical" :value="$cur?->medical"/>
                <x-field name="conveyance" type="number" step="0.01" label="Conveyance" :value="$cur?->conveyance"/>
                <x-field name="food" type="number" step="0.01" label="Food" :value="$cur?->food"/>
                <x-field name="source_note" label="Source (gazette no. / date)" class="col-span-2 md:col-span-3"/>
                <label class="inline-flex items-center gap-2 text-sm self-end pb-2"><input type="checkbox" name="components_verified" value="1"> {{ __('Components verified') }}</label>
                <div class="col-span-2 md:col-span-4"><button class="btn-primary btn-sm">{{ __('Save') }}</button></div>
            </form>
            @endif
            <div class="table-wrap"><table class="tbl text-sm">
                <thead><tr><th>{{ __('From') }}</th><th class="text-right">{{ __('Gross') }}</th><th class="text-right">{{ __('Basic') }}</th><th class="text-right">{{ __('House rent') }}</th><th class="text-right">{{ __('Med/Conv/Food') }}</th><th></th></tr></thead>
                <tbody>@forelse($g->versions as $v)
                    <tr x-data="{ e: false }">
                        <td>{{ fdate($v->effective_from) }} @if($loop->first)<span class="badge badge-green">{{ __('Current') }}</span>@endif</td>
                        <td class="text-right font-semibold">{{ money($v->gross, 0) }}</td>
                        <td class="text-right">{{ $v->basic ? money($v->basic, 0) : '—' }}</td>
                        <td class="text-right">{{ $v->house_rent ? money($v->house_rent, 0) : ($v->house_rent_pct ? n($v->house_rent_pct).'%' : '—') }}</td>
                        <td class="text-right">{{ $v->basic ? money($v->medical, 0).' / '.money($v->conveyance, 0).' / '.money($v->food, 0) : '—' }}</td>
                        <td class="text-right whitespace-nowrap">
                            @if($v->components_verified)<span class="badge badge-green">{{ __('Verified') }}</span>@else<span class="badge badge-amber" title="{{ $v->source_note }}">{{ __('Split not verified') }}</span>@endif
                            @if(can('wage_grades.edit'))
                                <button type="button" class="btn-light btn-sm" @click="e = !e"><x-icon name="edit" class="w-3.5 h-3.5"/></button>
                                <form method="post" action="{{ route('wage-grades.versions.destroy', $v) }}" class="inline" onsubmit="return confirm('{{ __('Delete this record?') }}')">@csrf @method('delete')<button class="btn-light btn-sm text-red-600"><x-icon name="trash" class="w-3.5 h-3.5"/></button></form>
                            @endif
                        </td>
                    </tr>
                    @if(can('wage_grades.edit'))
                    <tr x-show="e" x-cloak><td colspan="6" class="bg-surface-2">
                        <form method="post" action="{{ route('wage-grades.versions.update', $v) }}" class="grid grid-cols-2 md:grid-cols-4 gap-2">@csrf @method('put')
                            <x-field name="effective_from" type="date" label="Effective from" required :value="$v->effective_from"/>
                            <x-field name="gross" type="number" step="0.01" label="Gross" required :value="$v->gross"/>
                            <x-field name="basic" type="number" step="0.01" label="Basic" :value="$v->basic"/>
                            <x-field name="house_rent_pct" type="number" step="0.01" label="House rent % of basic" :value="$v->house_rent_pct"/>
                            <x-field name="house_rent" type="number" step="0.01" label="House rent" :value="$v->house_rent"/>
                            <x-field name="medical" type="number" step="0.01" label="Medical" :value="$v->medical"/>
                            <x-field name="conveyance" type="number" step="0.01" label="Conveyance" :value="$v->conveyance"/>
                            <x-field name="food" type="number" step="0.01" label="Food" :value="$v->food"/>
                            <x-field name="source_note" label="Source (gazette no. / date)" class="col-span-2 md:col-span-3" :value="$v->source_note"/>
                            <label class="inline-flex items-center gap-2 text-sm self-end pb-2"><input type="checkbox" name="components_verified" value="1" @checked($v->components_verified)> {{ __('Components verified') }}</label>
                            <div class="col-span-2 md:col-span-4"><button class="btn-primary btn-sm">{{ __('Save') }}</button></div>
                        </form>
                    </td></tr>
                    @endif
                @empty<tr><td colspan="6" class="text-center text-muted py-6">{{ __('No wage set yet.') }}</td></tr>@endforelse</tbody>
            </table></div>
        </div>
    @endforeach
    @if(can('wage_grades.create'))
        <form method="post" action="{{ route('wage-grades.store') }}" class="card card-pad grid grid-cols-2 gap-2 content-start">@csrf
            <div class="col-span-2 font-semibold">{{ __('Add grade') }}</div>
            <x-field name="name" label="Name" required/><x-field name="name_bn" label="Name (Bangla)"/>
            <x-field name="category" type="select" label="Category" :options="['worker' => label('worker'), 'staff' => label('staff')]" :empty="false"/>
            <x-field name="sort" type="number" label="Order"/>
            <div class="col-span-2"><button class="btn-primary btn-sm">{{ __('Save') }}</button></div>
        </form>
    @endif
    </div>
</x-app-layout>
