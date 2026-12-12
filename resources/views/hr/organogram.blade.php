<x-app-layout :title="__('Organogram Chart')">
    <x-page-header :title="__('Organogram Chart')" icon="layers" :subtitle="__('Company › Factory › Unit › Department › Section › Line, with working headcount')">
        <button onclick="window.print()" class="btn-light"><x-icon name="printer" class="w-4 h-4"/>{{ __('Print') }}</button>
    </x-page-header>
    <div class="grid lg:grid-cols-3 gap-5">
        <div class="card p-5 lg:col-span-2 overflow-x-auto">
            <div class="inline-flex items-center gap-2 rounded-xl bg-primary text-white px-4 py-2 font-semibold"><x-icon name="building" class="w-4 h-4"/>{{ $company?->label }} <span class="badge bg-white/20 text-white">{{ n($total) }}</span></div>
            @php
                $render = function ($nodes, $depth) use (&$render) {
                    $icons = ['factory', 'grid', 'layers', 'list', 'target'];
                    $html = '<ul class="ml-5 border-l border-line pl-4 mt-2 space-y-1.5">';
                    foreach ($nodes as $n) {
                        $html .= '<li x-data="{o:'.($depth < 2 ? 'true' : 'false').'}"><div class="flex items-center gap-2">';
                        if (! empty($n['children'])) $html .= '<button @click="o=!o" class="text-muted w-4" x-text="o ? \'−\' : \'+\'"></button>'; else $html .= '<span class="w-4"></span>';
                        $html .= '<span class="rounded-lg border border-line bg-surface px-2.5 py-1 text-sm">'.e($n['name']).'</span><span class="badge badge-gray">'.n($n['count']).'</span></div>';
                        if (! empty($n['children'])) $html .= '<div x-show="o" x-collapse>'.$render($n['children'], $depth + 1).'</div>';
                        $html .= '</li>';
                    }
                    return $html.'</ul>';
                };
            @endphp
            {!! $render($tree, 0) !!}
            @if($unassigned)<p class="text-sm text-muted mt-3">{{ __('Employees without a unit') }}: {{ n($unassigned) }}</p>@endif
            @if(empty($tree))<p class="text-muted mt-4">{{ __('Add factories, units, departments, sections and lines from the Organogram menu.') }}</p>@endif
        </div>
        <div class="card">
            <div class="p-4 font-semibold">{{ __('Designations') }}</div>
            <table class="tbl"><tbody>@foreach($designations as $d)<tr><td>{{ $d->label }}<div class="text-xs text-muted">{{ label($d->category) }}</div></td><td class="text-right">{{ n($d->employees_count) }}</td></tr>@endforeach</tbody></table>
        </div>
    </div>
</x-app-layout>
