@props(['rows' => 6])
<div data-skeleton class="p-4 space-y-3">
    @for($i = 0; $i < $rows; $i++)<div class="skeleton h-6 w-full" style="opacity: {{ 1 - $i * 0.12 }}"></div>@endfor
</div>
