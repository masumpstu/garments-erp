<x-app-layout :title="__('Roles & permissions')">
    <x-page-header :title="__('Roles & permissions')" icon="shield" :subtitle="__('Tick what each role can do. Super Admin always has full access.')">
        <div x-data="{o:false}" class="relative">
            <button class="btn-primary" @click="o=!o"><x-icon name="plus" class="w-4 h-4"/>{{ __('New role') }}</button>
            <form x-show="o" x-cloak @click.outside="o=false" method="post" action="{{ route('roles.store') }}" class="absolute right-0 mt-2 w-72 card p-3 z-20 space-y-2">@csrf
                <input name="name" class="input" placeholder="{{ __('Role name') }}" required>
                <select name="copy_from" class="input"><option value="">{{ __('Copy permissions from…') }}</option>@foreach($roles as $r)<option value="{{ $r->id }}">{{ $r->name }}</option>@endforeach</select>
                <button class="btn-primary btn-sm">{{ __('Create') }}</button>
            </form>
        </div>
    </x-page-header>
    <form method="post" action="{{ route('roles.update') }}" class="card">@csrf
        <div class="table-wrap max-h-[70vh]">
            <table class="tbl text-xs">
                <thead class="sticky top-0 z-10"><tr>
                    <th class="sticky left-0 bg-surface z-10">{{ __('Module') }} / {{ __('Action') }}</th>
                    @foreach($roles as $r)
                        <th class="text-center whitespace-nowrap">{{ __($r->name) }}<div class="text-muted font-normal">{{ n($r->users_count) }} {{ __('users') }}</div>
                            @if(!$r->is_system)<button form="delrole{{ $r->id }}" class="text-red-600 font-normal">{{ __('Delete') }}</button>@endif</th>
                    @endforeach
                </tr></thead>
                <tbody>
                @foreach($modules as $mod => $actions)
                    <tr class="bg-subtle"><td colspan="{{ $roles->count() + 1 }}" class="font-semibold">{{ __(\Str::headline($mod)) }}</td></tr>
                    @foreach($actions as $a)
                        <tr>
                            <td class="sticky left-0 bg-surface pl-6">{{ __(ucfirst($a)) }}</td>
                            @foreach($roles as $r)
                                <td class="text-center"><input type="checkbox" class="rounded" name="perm[{{ $r->id }}][{{ $mod }}.{{ $a }}]" value="1" @checked(in_array("$mod.$a", $perms[$r->id])) @disabled($r->slug === 'super-admin')></td>
                            @endforeach
                        </tr>
                    @endforeach
                @endforeach
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-line"><button class="btn-primary">{{ __('Save permissions') }}</button></div>
    </form>
    @foreach($roles as $r)<form id="delrole{{ $r->id }}" method="post" action="{{ route('roles.destroy', $r) }}" onsubmit="return confirm('{{ __('Delete this role?') }}')">@csrf @method('delete')</form>@endforeach
</x-app-layout>
