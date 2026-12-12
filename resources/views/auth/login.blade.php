<x-guest-layout :title="__('Login')">
<div class="min-h-screen grid lg:grid-cols-2">
    <div class="hidden lg:block relative bg-primary">
        @if(setting('login_image'))
            <img src="{{ asset('storage/'.setting('login_image')) }}" class="absolute inset-0 w-full h-full object-cover" alt="">
        @endif
        <div class="absolute inset-0 bg-gradient-to-t from-black/70 via-black/30 to-transparent"></div>
        <div class="absolute bottom-0 p-10 text-white">
            <h2 class="text-3xl font-heading font-semibold mb-2">{{ setting('login_title') ?: setting('app_name') }}</h2>
            <p class="opacity-90 max-w-md">{{ setting('login_subtitle') }}</p>
        </div>
    </div>
    <div class="flex items-center justify-center p-6">
        <div class="w-full max-w-sm">
            <div class="flex items-center gap-3 mb-8">
                @if(setting('logo'))<img src="{{ asset('storage/'.setting('logo')) }}" class="h-12 w-auto" alt="">@else<div class="h-12 w-12 rounded-xl bg-primary text-white grid place-items-center"><x-icon name="factory"/></div>@endif
                <div><div class="font-heading text-xl font-semibold">{{ app()->getLocale() === 'bn' ? setting('app_name_bn') : setting('app_name') }}</div><div class="text-sm text-muted">{{ __('Garments ERP + HR + Payroll') }}</div></div>
            </div>
            @if(session('ok'))<div class="mb-4 rounded-lg bg-green-50 text-green-800 px-3 py-2 text-sm dark:bg-green-950 dark:text-green-200">{{ session('ok') }}</div>@endif
            <form method="post" action="{{ route('login') }}" class="card p-6 space-y-4">@csrf
                <x-field name="login" :label="__('Email / username / mobile')" required autofocus/>
                <x-field name="password" type="password" :label="__('Password')" required/>
                @error('login')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remember" value="1" class="rounded"> {{ __('Remember me') }}</label>
                <button class="btn-primary w-full justify-center">{{ __('Login') }}</button>
            </form>
            <div class="mt-6 flex justify-center gap-2 text-sm">
                <a href="{{ route('pref.locale', 'bn') }}" class="btn-light btn-sm">বাংলা</a>
                <a href="{{ route('pref.locale', 'en') }}" class="btn-light btn-sm">English</a>
                <button type="button" class="btn-light btn-sm" onclick="toggleDark()"><x-icon name="moon" class="w-4 h-4"/></button>
            </div>
        </div>
    </div>
</div>
</x-guest-layout>
