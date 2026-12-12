<x-app-layout :title="__('User')">
    <x-page-header :title="$user->exists ? __('Edit user') : __('New user')" icon="user"/>
    <form method="post" action="{{ $user->exists ? route('users.update', $user) : route('users.store') }}" class="card p-5 max-w-4xl">@csrf @if($user->exists) @method('put') @endif
        <div class="grid md:grid-cols-2 gap-4">
            <x-field name="name" :label="__('Name')" :value="$user->name" required/>
            <x-field name="email" type="email" :label="__('Email')" :value="$user->email" required/>
            <x-field name="username" :label="__('Username')" :value="$user->username"/>
            <x-field name="phone" :label="__('Mobile')" :value="$user->phone"/>
            <x-field name="role_id" type="select" :label="__('Role')" :options="$roles->map(fn($r)=>__($r))->all()" :value="$user->role_id" required/>
            <x-field name="locale" type="select" :label="__('Language')" :options="['bn'=>'বাংলা','en'=>'English']" :value="$user->locale" :empty="false"/>
            @if(auth()->user()->isSuperAdmin())<x-field name="company_id" type="select" :label="__('Company')" :options="$companies" :value="$user->company_id" :help="__('Leave empty for access to all companies (Super Admin only)')"/>@endif
            <x-field name="factory_id" type="select" :label="__('Restrict to factory')" :options="$factories" :value="$user->factory_id" :help="__('Leave empty to see all factories')"/>
            <x-field name="unit_id" type="select" :label="__('Restrict to unit')" :options="$units" :value="$user->unit_id"/>
            <x-field name="employee_id" type="select" searchable :label="__('Linked employee (for self-service)')" :options="$employees" :value="$user->employee_id"/>
            <x-field name="password" type="password" :label="__('Password')" :required="!$user->exists" :help="$user->exists ? __('Leave empty to keep the current password') : null"/>
            <x-field name="password_confirmation" type="password" :label="__('Confirm password')"/>
            <x-field name="is_active" type="checkbox" :label="__('Active')" :value="$user->is_active"/>
        </div>
        <div class="mt-5 flex gap-2"><button class="btn-primary">{{ __('Save') }}</button><a href="{{ route('users.index') }}" class="btn-light">{{ __('Cancel') }}</a></div>
    </form>
</x-app-layout>
