<x-app-layout :title="__($spec['title'])">
    <x-page-header :title="__($spec['title'])" :icon="$spec['icon'] ?? 'list'" :subtitle="isset($spec['note']) ? __($spec['note']) : null">
        @if(can($spec['perm'].'.create'))
            <div x-data="{ o:false }" class="relative">
                <button class="btn-light" @click="o=!o"><x-icon name="upload" class="w-4 h-4"/>{{ __('Import') }}</button>
                <div x-show="o" x-cloak @click.outside="o=false" class="absolute right-0 mt-2 w-72 card p-3 z-10 text-sm">
                    <form method="post" enctype="multipart/form-data" action="{{ route('res.import', $spec['key']) }}" class="space-y-2">@csrf
                        <input type="file" name="file" accept=".xlsx,.csv" class="input py-1" required>
                        <div class="flex gap-2"><button class="btn-primary btn-sm">{{ __('Upload') }}</button>
                        <a class="btn-light btn-sm" href="{{ route('res.index', ['resource' => $spec['key'], 'template' => 1]) }}" data-no-transition>{{ __('Template') }}</a></div>
                    </form>
                </div>
            </div>
        @endif
        <a class="btn-light" data-no-transition href="{{ request()->fullUrlWithQuery(['export' => 'xlsx']) }}"><x-icon name="download" class="w-4 h-4"/>Excel</a>
        @if(can($spec['perm'].'.create'))
            <a class="btn-primary" href="{{ route('res.create', $spec['key']) }}"><x-icon name="plus" class="w-4 h-4"/>{{ __('Add new') }}</a>
        @endif
    </x-page-header>

    <div class="card">
        <form class="p-3 md:p-4 flex flex-wrap gap-2 border-b border-line" method="get">
            <div class="relative flex-1 min-w-48">
                <x-icon name="search" class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-muted"/>
                <input name="q" value="{{ request('q') }}" class="input pl-9" placeholder="{{ __('Search...') }}">
            </div>
            @foreach($spec['fields'] as $k => $f)
                @if(!empty($f['filter']))
                    <select name="f_{{ $k }}" class="input w-auto" onchange="this.form.submit()">
                        <option value="">{{ __($f['label']) }}: {{ __('All') }}</option>
                        @foreach(\App\Support\Resources::options($f) as $ov => $ol)
                            <option value="{{ $ov }}" @selected(request('f_'.$k) == $ov)>{{ $ol }}</option>
                        @endforeach
                    </select>
                @endif
            @endforeach
            <button class="btn-light"><x-icon name="filter" class="w-4 h-4"/>{{ __('Filter') }}</button>
        </form>
        <x-skeleton-table/>
        <div class="table-wrap hidden" data-after-load>
            <table class="tbl">
                <thead><tr>
                    <th class="w-12">#</th>
                    @foreach($columns as $c)<th>{{ __($c['label']) }}</th>@endforeach
                    <th class="text-right">{{ __('Action') }}</th>
                </tr></thead>
                <tbody>
                @forelse($rows as $i => $row)
                    <tr>
                        <td class="text-muted">{{ n($rows->firstItem() + $i) }}</td>
                        @foreach($columns as $c)<td>{!! \App\Http\Controllers\CrudController::display($row, $c) !!}</td>@endforeach
                        <td class="text-right whitespace-nowrap">
                            @foreach($spec['actions'] ?? [] as [$alabel, $aroute, $aicon, $cond])
                                @if($cond($row))<a href="{{ route($aroute, $row->id) }}" class="btn-light btn-sm" title="{{ __($alabel) }}"><x-icon :name="$aicon" class="w-3.5 h-3.5"/><span class="hidden xl:inline">{{ __($alabel) }}</span></a>@endif
                            @endforeach
                            @if(can($spec['perm'].'.edit'))<a href="{{ route('res.edit', [$spec['key'], $row->id]) }}" class="btn-light btn-sm" title="{{ __('Edit') }}"><x-icon name="edit" class="w-3.5 h-3.5"/></a>@endif
                            @if(can($spec['perm'].'.delete'))
                                <form method="post" action="{{ route('res.destroy', [$spec['key'], $row->id]) }}" class="inline" onsubmit="return confirm('{{ __('Delete this record?') }}')">@csrf @method('delete')
                                    <button class="btn-light btn-sm text-red-600" title="{{ __('Delete') }}"><x-icon name="trash" class="w-3.5 h-3.5"/></button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="{{ count($columns) + 2 }}" class="text-center text-muted py-10">{{ __('No records found.') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-3">{{ $rows->links() }}</div>
    </div>
</x-app-layout>
