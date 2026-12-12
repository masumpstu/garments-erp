<x-app-layout :title="__('Login history')">
    <x-page-header :title="__('Login history')" icon="history"/>
    <div class="card">
        <form class="p-3 flex gap-2 border-b border-line"><select name="user_id" class="input w-auto" onchange="this.form.submit()"><option value="">{{ __('User') }}: {{ __('All') }}</option>@foreach($users as $id => $nm)<option value="{{ $id }}" @selected(request('user_id')==$id)>{{ $nm }}</option>@endforeach</select></form>
        <div class="table-wrap"><table class="tbl text-sm">
            <thead><tr><th>{{ __('Time') }}</th><th>{{ __('User') }}</th><th>{{ __('Login') }}</th><th>IP</th><th>{{ __('Browser') }}</th><th>{{ __('Result') }}</th></tr></thead>
            <tbody>@foreach($rows as $r)<tr><td class="text-xs whitespace-nowrap">{{ fdate($r->created_at, 'd M Y h:i A', false) }}</td><td>{{ $r->user?->name }}</td><td>{{ $r->login }}</td><td>{{ $r->ip }}</td><td class="text-xs">{{ \Str::limit($r->user_agent, 60) }}</td><td><x-status :value="$r->success ? 'success' : 'failed'"/></td></tr>@endforeach</tbody>
        </table></div>
        <div class="p-3">{{ $rows->links() }}</div>
    </div>
</x-app-layout>
