@props(['title', 'subtitle' => null, 'icon' => null])
<div class="flex flex-wrap items-center gap-3 mb-5">
    @if($icon)<div class="h-11 w-11 rounded-xl bg-primary-soft text-primary grid place-items-center"><x-icon :name="$icon"/></div>@endif
    <div class="flex-1 min-w-0">
        <h1 class="text-xl md:text-2xl font-semibold">{{ $title }}</h1>
        @if($subtitle)<p class="text-sm text-muted">{{ $subtitle }}</p>@endif
    </div>
    <div class="flex flex-wrap gap-2 no-print">{{ $slot }}</div>
</div>
