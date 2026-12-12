<x-app-layout :title="__('Users')">
    <x-page-header :title="__('Users')" icon="users">
        <a href="{{ route('users.create') }}" class="btn-primary"><x-icon name="plus" class="w-4 h-4"/>{{ __('Add new') }}</a>
    </x-page-header>
    <div class="card">
        <form class="p-3 flex flex-wrap gap-2 border-b border-line">
            <input name="q" value="{{ request('q') }}" class="input flex-1 min-w-48" placeholder="{{ __('Search...') }}">
            <select name="role_id" class="input w-auto" onchange="this.form.submit()"><option value="">{{ __('Role') }}: {{ __('All') }}</option>@foreach($roles as $id => $n)<option value="{{ $id }}" @selected(request('role_id') == $id)>{{ __($n) }}</option>@endforeach</select>
            <button class="btn-light">{{ __('Filter') }}</button>
        </form>
        <div class="table-wrap"><table class="tbl">
            <thead><tr><th>{{ __('Name') }}</th><th>{{ __('Login') }}</th><th>{{ __('Role') }}</th><th>{{ __('Access') }}</th><th>{{ __('Last login') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
            <tbody>@foreach($users as $u)
                <tr><td class="font-medium">{{ $u->name }}</td><td class="text-xs">{{ $u->email }}<br>{{ $u->username }} {{ $u->phone }}</td><td>{{ __($u->role?->name) }}</td>
                    <td class="text-xs">{{ $u->company?->name ?? __('All companies') }}@if($u->factory) › {{ $u->factory->name }}@endif @if($u->unit) › {{ $u->unit->name }}@endif</td>
                    <td class="text-xs">{{ $u->last_login_at ? fdate($u->last_login_at, 'd M Y h:i A', false) : '—' }}</td>
                    <td><x-status :value="$u->is_active ? 'active' : 'inactive'"/></td>
                    <td class="text-right whitespace-nowrap"><a href="{{ route('users.edit', $u) }}" class="btn-light btn-sm"><x-icon name="edit" class="w-3.5 h-3.5"/></a>
                        <form method="post" action="{{ route('users.destroy', $u) }}" class="inline" onsubmit="return confirm('{{ __('Delete this record?') }}')">@csrf @method('delete')<button class="btn-light btn-sm text-red-600"><x-icon name="trash" class="w-3.5 h-3.5"/></button></form></td></tr>
            @endforeach</tbody>
        </table></div>
        <div class="p-3">{{ $users->links() }}</div>
    </div>
</x-app-layout>
