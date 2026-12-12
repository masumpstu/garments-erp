<x-app-layout :title="__('All Reports')">
    <x-page-header :title="__('All Reports')" icon="bar" :subtitle="__('Every report your role can open, in one place.')"/>
    <div class="grid md:grid-cols-2 xl:grid-cols-3 gap-4">
        @foreach($groups as [$title, $icon, $items])
            <div class="card">
                <div class="p-3 border-b border-line font-semibold flex items-center gap-2"><x-icon :name="$icon" class="w-5 h-5 text-primary"/>{{ $title }}</div>
                <ul class="p-2">
                    @foreach($items as [$perm, $label, $url])
                        <li><a href="{{ $url }}" class="flex items-center gap-2 px-2 py-1.5 rounded hover:bg-black/5 dark:hover:bg-white/5"><x-icon name="chevron-right" class="w-4 h-4 text-muted"/>{{ $label }}</a></li>
                    @endforeach
                </ul>
            </div>
        @endforeach
    </div>
</x-app-layout>
