<x-app-layout :title="__($spec['title'])">
    <x-page-header :title="($row->exists ? __('Edit') : __('Add new')).' — '.__($spec['title'])" :icon="$spec['icon'] ?? 'edit'">
        <a href="{{ route('res.index', $spec['key']) }}" class="btn-light"><x-icon name="chevron-left" class="w-4 h-4"/>{{ __('Back') }}</a>
    </x-page-header>
    <form method="post" enctype="multipart/form-data" action="{{ $row->exists ? route('res.update', [$spec['key'], $row->id]) : route('res.store', $spec['key']) }}" class="card card-pad">
        @csrf @if($row->exists) @method('put') @endif
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            @foreach($spec['fields'] as $k => $f)
                @php
                    $default = $f['default'] ?? null; if ($default instanceof \Closure) $default = $default();
                    $value = $row->exists ? $row->$k : $default;
                    $span = ['1' => '', '2' => 'md:col-span-2', '3' => 'md:col-span-3'][(string) ($f['col'] ?? 1)];
                @endphp
                @if($f['type'] === 'repeater')
                    @php $items = old($k, $value ?? []) ?: []; $sub = $f['fields']; @endphp
                    <div class="{{ $span }}" x-data="{ items: @js(array_values($items)), blank: @js(array_fill_keys(array_keys($sub), '')) }">
                        <label class="label">{{ __($f['label']) }}</label>
                        @if(!empty($f['help']))<p class="text-xs text-muted mb-2">{{ __($f['help']) }}</p>@endif
                        <div class="table-wrap border border-line rounded-lg">
                            <table class="tbl">
                                <thead><tr><th>#</th>@foreach($sub as $sk => $sf)<th>{{ __($sf['label']) }}</th>@endforeach<th></th></tr></thead>
                                <tbody>
                                <template x-for="(it, i) in items" :key="i">
                                    <tr>
                                        <td x-text="bnDigits(i+1)"></td>
                                        @foreach($sub as $sk => $sf)
                                            <td>
                                                @if(($sf['type'] ?? 'text') === 'select')
                                                    <select class="input py-1" :name="`{{ $k }}[${i}][{{ $sk }}]`" x-model="it.{{ $sk }}">@foreach($sf['options'] as $ov => $ol)<option value="{{ $ov }}">{{ __($ol) }}</option>@endforeach</select>
                                                @else
                                                    <input class="input py-1" type="{{ $sf['type'] ?? 'text' }}" :name="`{{ $k }}[${i}][{{ $sk }}]`" x-model="it.{{ $sk }}">
                                                @endif
                                            </td>
                                        @endforeach
                                        <td><button type="button" class="btn-light btn-sm text-red-600" @click="items.splice(i,1)"><x-icon name="x" class="w-3.5 h-3.5"/></button></td>
                                    </tr>
                                </template>
                                </tbody>
                            </table>
                        </div>
                        <button type="button" class="btn-light btn-sm mt-2" @click="items.push({...blank})"><x-icon name="plus" class="w-3.5 h-3.5"/>{{ __('Add row') }}</button>
                    </div>
                @else
                    <x-field :class="$span" :name="$k" :label="$f['label']" :type="$f['type']" :value="$value"
                             :options="$f['type'] === 'select' ? \App\Support\Resources::options($f) : []"
                             :required="str_contains($f['rules'] ?? '', 'required')" :help="$f['help'] ?? null" :step="$f['step'] ?? null"
                             :searchable="$f['searchable'] ?? false" :readonly="!empty($f['readonly'])"/>
                @endif
            @endforeach
        </div>
        <div class="mt-6 flex gap-2">
            <button class="btn-primary"><x-icon name="check" class="w-4 h-4"/>{{ __('Save') }}</button>
            <a href="{{ route('res.index', $spec['key']) }}" class="btn-light">{{ __('Cancel') }}</a>
        </div>
    </form>
</x-app-layout>
