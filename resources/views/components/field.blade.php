@props(['name', 'label' => null, 'type' => 'text', 'value' => null, 'options' => [], 'required' => false, 'help' => null, 'step' => null, 'placeholder' => null, 'searchable' => false, 'readonly' => false, 'multiple' => false, 'empty' => true])
@php
    $id = 'f_'.str_replace(['[', ']', '.'], '_', $name);
    $dot = str_replace(['[', ']'], ['.', ''], $name);
    $val = old($dot, $value);
    if ($val instanceof \Carbon\CarbonInterface) $val = $type === 'month' ? $val->format('Y-m') : ($type === 'datetime-local' ? $val->format('Y-m-d\TH:i') : $val->format('Y-m-d'));
    if ($type === 'month' && is_string($val) && strlen($val) >= 7) $val = substr($val, 0, 7);
    if ($type === 'time' && is_string($val)) $val = substr($val, 0, 5);
@endphp
<div {{ $attributes->merge(['class' => '']) }}>
    @if($label && $type !== 'checkbox')
        <label for="{{ $id }}" class="label">{{ __($label) }} @if($required)<span class="text-red-600">*</span>@endif</label>
    @endif
    @switch($type)
        @case('textarea')
            <textarea id="{{ $id }}" name="{{ $name }}" rows="3" class="input" @readonly($readonly) @required($required) placeholder="{{ $placeholder }}">{{ $val }}</textarea>
            @break
        @case('select')
            @if($searchable)
                <div x-data="{ q: '', open: false }" class="relative">
                    <input type="text" x-model="q" placeholder="{{ __('Type to filter...') }}" class="input mb-1 text-xs py-1.5">
                    <select id="{{ $id }}" name="{{ $name }}" class="input" @required($required) x-effect="
                        const t = q.toLowerCase();
                        [...$el.options].forEach(o => { o.hidden = t && !o.text.toLowerCase().includes(t) && o.value !== ''; });
                        if (t) { const f = [...$el.options].find(o => !o.hidden && o.value !== ''); if (f && $el.selectedOptions[0]?.hidden) $el.value = f.value; }
                    ">
                        @if($empty)<option value="">— {{ __('Select') }} —</option>@endif
                        @foreach($options as $k => $o)<option value="{{ $k }}" @selected((string) $val === (string) $k)>{{ is_string($o) ? __($o) : $o }}</option>@endforeach
                    </select>
                </div>
            @else
                <select id="{{ $id }}" name="{{ $name }}{{ $multiple ? '[]' : '' }}" class="input" @required($required) @disabled($readonly) @if($multiple) multiple size="6" @endif>
                    @if($empty && ! $multiple)<option value="">— {{ __('Select') }} —</option>@endif
                    @foreach($options as $k => $o)<option value="{{ $k }}" @selected($multiple ? in_array($k, (array) $val) : (string) $val === (string) $k)>{{ is_string($o) ? __($o) : $o }}</option>@endforeach
                </select>
            @endif
            @break
        @case('checkbox')
            <label class="inline-flex items-center gap-2 mt-6 cursor-pointer">
                <input type="hidden" name="{{ $name }}" value="0">
                <input type="checkbox" id="{{ $id }}" name="{{ $name }}" value="1" class="h-4 w-4 accent-[var(--c-primary)]" @checked($val)>
                <span class="text-sm">{{ __($label) }}</span>
            </label>
            @break
        @case('image')
        @case('file')
            <input type="file" id="{{ $id }}" name="{{ $name }}" class="input py-1.5" @if($type === 'image') accept="image/*" @endif>
            @if($val)
                <div class="mt-2 flex items-center gap-2 text-xs">
                    @if($type === 'image')<img src="{{ asset('storage/'.$val) }}" class="h-14 rounded-lg border border-line object-cover">@endif
                    <a href="{{ asset('storage/'.$val) }}" target="_blank" class="text-primary underline">{{ __('Current file') }}</a>
                </div>
            @endif
            @break
        @default
            <input type="{{ $type === 'datetime-display' ? 'text' : $type }}" id="{{ $id }}" name="{{ $name }}" value="{{ is_array($val) ? '' : $val }}" class="input {{ $readonly ? 'bg-subtle' : '' }}" @readonly($readonly) @required($required) @if($step) step="{{ $step }}" @endif placeholder="{{ $placeholder }}">
    @endswitch
    @if($help)<p class="text-xs text-muted mt-1">{{ __($help) }}</p>@endif
    @error($dot)<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
</div>
