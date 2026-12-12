@props(['label', 'value', 'icon' => 'chart', 'tone' => 'primary', 'hint' => null, 'href' => null])
<{{ $href ? 'a href='.$href : 'div' }} class="stat hover:border-primary/40 transition">
    <div class="flex items-center justify-between">
        <span class="text-sm text-muted">{{ $label }}</span>
        <span class="h-9 w-9 rounded-lg grid place-items-center {{ $tone === 'accent' ? 'bg-accent-soft text-accent' : ($tone === 'red' ? 'bg-red-100 text-red-700 dark:bg-red-950 dark:text-red-300' : 'bg-primary-soft text-primary') }}"><x-icon :name="$icon" class="w-4 h-4"/></span>
    </div>
    <div class="text-2xl font-heading font-semibold">{{ $value }}</div>
    @if($hint)<div class="text-xs text-muted">{{ $hint }}</div>@endif
</{{ $href ? 'a' : 'div' }}>
