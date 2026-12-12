<x-app-layout :title="$title">
    <x-page-header :title="$title" icon="printer" :subtitle="$sub">
        <a href="{{ request()->fullUrlWithQuery(['export' => 'xlsx']) }}" class="btn-light"><x-icon name="download" class="w-4 h-4"/>Excel</a>
        @if($pdf ?? false)<a target="_blank" href="{{ request()->fullUrlWithQuery(['export' => 'pdf']) }}" class="btn-light"><x-icon name="file" class="w-4 h-4"/>PDF</a>@endif
        <button onclick="window.print()" class="btn-primary"><x-icon name="printer" class="w-4 h-4"/>{{ __('Print') }}</button>
    </x-page-header>
    <div class="card">
        @if($period !== 'none')<form class="p-3 flex flex-wrap gap-2 border-b border-line no-print">
            @if($period === 'date')<input type="date" name="date" value="{{ $date->toDateString() }}" class="input w-auto">@endif
            @if($period === 'range')<input type="date" name="from" value="{{ $from->toDateString() }}" class="input w-auto"><input type="date" name="to" value="{{ $to->toDateString() }}" class="input w-auto">@endif
            @if($period === 'month')<input type="month" name="month" value="{{ $month->format('Y-m') }}" class="input w-auto">@endif
            @if($period !== 'none' && $type !== 'line' && $type !== 'gate')@include('hr.partials.emp-filters')@endif
            @if($type === 'ot')<label class="inline-flex items-center gap-1 text-sm"><input type="checkbox" name="flagged" value="1" @checked(request('flagged'))> {{ __('OT red flags only') }}</label>@endif
            <button class="btn-light">{{ __('Show') }}</button>
        </form>@endif
        <div class="p-3">
            <x-print-head :title="$title" :sub="$sub"/>
            <div class="table-wrap"><table class="tbl tbl-print">
                <thead><tr><th>#</th>@foreach($headers as $h)<th>{{ $h }}</th>@endforeach</tr></thead>
                <tbody>@forelse($rows as $i => $row)<tr class="{{ collect($row)->contains(fn($c) => is_string($c) && str_starts_with($c, '⚑')) ? 'bg-red-50 dark:bg-red-950/30' : '' }}"><td>{{ n($i + 1) }}</td>@foreach($row as $c)<td>{{ $c }}</td>@endforeach</tr>
                @empty<tr><td colspan="{{ count($headers) + 1 }}" class="text-center text-muted py-8">{{ __('No records found.') }}</td></tr>@endforelse</tbody>
                @if($foot)<tfoot><tr class="font-semibold"><td></td>@foreach($foot as $c)<td>{{ $c }}</td>@endforeach</tr></tfoot>@endif
            </table></div>
            <div class="hidden print:flex justify-between mt-12 text-sm"><span>{{ __('Prepared by') }}</span><span>{{ __('Checked by') }}</span><span>{{ __('Approved by') }}</span></div>
        </div>
    </div>
</x-app-layout>
