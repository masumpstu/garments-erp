<x-app-layout :title="__('Leave Balance')">
    <x-page-header :title="__('Leave Balance')" icon="list" :subtitle="n($year)">
        <a data-no-transition class="btn-light" href="{{ request()->fullUrlWithQuery(['export' => 'xlsx']) }}"><x-icon name="download" class="w-4 h-4"/>Excel</a>
    </x-page-header>
    <div class="card">
        <form class="p-3 flex flex-wrap gap-2 border-b border-line">
            <input name="q" value="{{ request('q') }}" class="input w-48" placeholder="{{ __('Search...') }}">
            @include('hr.partials.emp-filters')
            <input type="number" name="year" value="{{ $year }}" class="input w-24"><button class="btn-light">{{ __('Filter') }}</button>
        </form>
        <div class="table-wrap"><table class="tbl text-sm">
            <thead><tr><th>{{ __('Employee') }}</th>@foreach($types as $t)<th class="text-center">{{ $t->code }}<div class="text-xs font-normal">{{ __('used') }} / {{ __('balance') }}</div></th>@endforeach</tr></thead>
            <tbody>@foreach($data as $d)<tr><td>{{ $d['e']->label }}</td>@foreach($types as $t)@php $b = $d['b'][$t->id]; @endphp<td class="text-center {{ $b['eligible'] ? '' : 'text-muted' }}">{{ n($b['used']) }} / <b>{{ n($b['balance']) }}</b></td>@endforeach</tr>@endforeach</tbody>
        </table></div>
        <div class="p-3">{{ $rows->links() }}</div>
    </div>
</x-app-layout>
