<x-app-layout :title="__('My Profile')">
    <x-page-header :title="__('My Profile')" icon="user" :subtitle="$user->role?->name"/>
    <div class="grid lg:grid-cols-2 gap-5">
        <form method="post" action="{{ route('profile.update') }}" class="card p-5 space-y-4">@csrf
            <h3 class="font-semibold">{{ __('Basic information') }}</h3>
            <x-field name="name" :label="__('Name')" :value="$user->name" required/>
            <x-field name="phone" :label="__('Mobile')" :value="$user->phone"/>
            <div class="grid grid-cols-2 gap-3">
                <x-field name="locale" type="select" :label="__('Language')" :value="$user->locale" :options="['bn' => 'বাংলা', 'en' => 'English']" :empty="false"/>
                <x-field name="numerals" type="select" :label="__('Numerals')" :value="$user->numerals" :options="['' => __('Default'), 'bn' => '১২৩ বাংলা', 'en' => '123 English']" :empty="false"/>
            </div>
            <button class="btn-primary">{{ __('Save') }}</button>
        </form>
        <form method="post" action="{{ route('profile.password') }}" class="card p-5 space-y-4">@csrf
            <h3 class="font-semibold">{{ __('Change password') }}</h3>
            @if(session('password_expired'))<p class="text-sm text-amber-700">{{ __('Your password has expired. Please set a new one.') }}</p>@endif
            <x-field name="current_password" type="password" :label="__('Current password')" required/>
            <x-field name="password" type="password" :label="__('New password')" required :help="__('At least :n characters', ['n' => n(setting('password_min_length'))]).(setting('password_require_mixed') ? ', '.__('with upper/lower case letters and a number') : '')"/>
            <x-field name="password_confirmation" type="password" :label="__('Confirm password')" required/>
            <button class="btn-primary">{{ __('Change password') }}</button>
        </form>
    </div>
</x-app-layout>
