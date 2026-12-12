<x-app-layout :title="__('Final settlement')">
    <x-page-header :title="__('Final settlement')" icon="logout" :subtitle="$s->employee?->label.' · '.label($s->type)">
        <a target="_blank" href="{{ route('separations.pdf', $s) }}" class="btn-light"><x-icon name="printer" class="w-4 h-4"/>PDF</a>
        @if($s->status === 'pending')
            <form method="post" action="{{ route('separations.recalc', $s) }}">@csrf<button class="btn-light"><x-icon name="refresh" class="w-4 h-4"/>{{ __('Recalculate') }}</button></form>
            @if(can('separation.approve'))<form method="post" action="{{ route('separations.approve', $s) }}" onsubmit="return confirm('{{ __('Approve and mark the employee as separated?') }}')">@csrf<button class="btn-primary">{{ __('Approve') }}</button></form>@endif
            <form method="post" action="{{ route('separations.destroy', $s) }}">@csrf @method('delete')<button class="btn-light text-red-600"><x-icon name="trash" class="w-4 h-4"/></button></form>
        @endif
    </x-page-header>
    <div class="grid lg:grid-cols-3 gap-5">
        <div class="card p-5 text-sm space-y-1">
            <div><span class="text-muted">{{ __('Status') }}:</span> <x-status :value="$s->status"/></div>
            <div><span class="text-muted">{{ __('Notice date') }}:</span> {{ fdate($s->notice_date, null, false) }}</div>
            <div><span class="text-muted">{{ __('Last working day') }}:</span> {{ fdate($s->last_working_date, null, false) }}</div>
            <div><span class="text-muted">{{ __('Notice days given') }}:</span> {{ n($s->notice_given_days) }}</div>
            <div><span class="text-muted">{{ __('Reason') }}:</span> {{ $s->reason }}</div>
        </div>
        <div class="card lg:col-span-2">@include('hr.separations._table', ['c' => $s->settlement])</div>
    </div>
</x-app-layout>
