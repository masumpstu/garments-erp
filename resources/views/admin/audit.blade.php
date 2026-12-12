<x-app-layout :title="__('Audit log')">
    <x-page-header :title="__('Audit log')" icon="history" :subtitle="__('Who changed what, when — with old and new values.')">
        <a href="{{ route('audit.logins') }}" class="btn-light">{{ __('Login history') }}</a>
    </x-page-header>
    <div class="card">
        <form class="p-3 flex flex-wrap gap-2 border-b border-line">
            <select name="user_id" class="input w-auto"><option value="">{{ __('User') }}: {{ __('All') }}</option>@foreach($users as $id => $nm)<option value="{{ $id }}" @selected(request('user_id')==$id)>{{ $nm }}</option>@endforeach</select>
            <select name="event" class="input w-auto"><option value="">{{ __('Event') }}: {{ __('All') }}</option>@foreach(['created','updated','deleted','permissions','approved','locked'] as $e)<option value="{{ $e }}" @selected(request('event')==$e)>{{ label($e) }}</option>@endforeach</select>
            <input name="type" value="{{ request('type') }}" class="input w-40" placeholder="{{ __('Record type') }}">
            <input name="record" value="{{ request('record') }}" class="input w-24" placeholder="ID">
            <input type="date" name="from" value="{{ request('from') }}" class="input w-auto"><input type="date" name="to" value="{{ request('to') }}" class="input w-auto">
            <button class="btn-light">{{ __('Filter') }}</button>
        </form>
        <div class="table-wrap"><table class="tbl text-sm">
            <thead><tr><th>{{ __('Time') }}</th><th>{{ __('User') }}</th><th>{{ __('Event') }}</th><th>{{ __('Record') }}</th><th>{{ __('Changes') }}</th></tr></thead>
            <tbody>@forelse($logs as $l)
                @php $old = $l->oldArray(); $new = $l->newArray(); $keys = array_unique(array_merge(array_keys($old), array_keys($new))); @endphp
                <tr class="align-top"><td class="whitespace-nowrap text-xs">{{ fdate($l->created_at, 'd M Y h:i A', false) }}<div class="text-muted">{{ $l->ip }}</div></td>
                    <td>{{ $l->user?->name ?? __('System') }}</td><td><x-status :value="$l->event"/></td>
                    <td class="text-xs">{{ class_basename($l->auditable_type) }} #{{ $l->auditable_id }}</td>
                    <td class="text-xs" x-data="{o:false}">
                        @if(array_is_list($new) && $new)
                            <div>{{ implode(', ', array_slice($new, 0, 12)) }}{{ count($new) > 12 ? '…' : '' }}</div>
                        @else
                        <button class="text-primary" @click="o=!o">{{ n(count($keys)) }} {{ __('fields') }}</button>
                        <table x-show="o" x-cloak class="mt-1 w-full">@foreach($keys as $k)<tr><td class="pr-2 text-muted">{{ $k }}</td><td class="pr-2 line-through text-red-600">{{ \Str::limit(is_array($old[$k] ?? null) ? json_encode($old[$k]) : ($old[$k] ?? ''), 60) }}</td><td class="text-green-700">{{ \Str::limit(is_array($new[$k] ?? null) ? json_encode($new[$k]) : ($new[$k] ?? ''), 60) }}</td></tr>@endforeach</table>
                        @endif
                    </td></tr>
            @empty<tr><td colspan="5" class="text-center text-muted py-8">{{ __('No records found.') }}</td></tr>@endforelse</tbody>
        </table></div>
        <div class="p-3">{{ $logs->links() }}</div>
    </div>
</x-app-layout>
