<x-guest-layout :title="__('Install')">
<div class="max-w-3xl mx-auto p-6 space-y-5">
    <div class="flex items-center gap-3">
        <div class="h-12 w-12 rounded-xl bg-primary text-white grid place-items-center"><x-icon name="factory"/></div>
        <div><h1 class="text-2xl font-heading font-semibold">Garments ERP — {{ __('Installation') }}</h1>
        <p class="text-sm text-muted">{{ __('No terminal needed. Fill in the steps below.') }}</p></div>
        <div class="ml-auto flex gap-2"><a href="{{ route('pref.locale', 'bn') }}" class="btn-light btn-sm">বাংলা</a><a href="{{ route('pref.locale', 'en') }}" class="btn-light btn-sm">EN</a></div>
    </div>
    @if(session('ok'))<div class="rounded-lg bg-green-50 text-green-800 px-3 py-2 text-sm">{{ session('ok') }}</div>@endif
    @if(session('err'))<div class="rounded-lg bg-red-50 text-red-800 px-3 py-2 text-sm break-words">{{ session('err') }}</div>@endif
    @if($errors->any())<div class="rounded-lg bg-red-50 text-red-800 px-3 py-2 text-sm">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif

    <div class="card p-5">
        <h3 class="font-semibold mb-3">১. {{ __('Server requirements') }}</h3>
        <div class="grid sm:grid-cols-2 gap-2 text-sm">
            @foreach($checks as $label => $ok)
                <div class="flex items-center gap-2"><span class="badge {{ $ok ? 'badge-green' : 'badge-red' }}">{{ $ok ? '✓' : '✗' }}</span>{{ $label }}</div>
            @endforeach
        </div>
    </div>

    <form method="post" action="{{ route('install.database') }}" class="card p-5 space-y-3 {{ $step > 1 ? 'opacity-60' : '' }}">@csrf
        <h3 class="font-semibold">২. {{ __('Database (create it in cPanel > MySQL Databases first)') }}</h3>
        <x-field name="app_url" :label="__('Website address (URL)')" :value="old('app_url', request()->getSchemeAndHttpHost())" required/>
        <div class="grid sm:grid-cols-2 gap-3">
            <x-field name="db_host" :label="__('DB host')" value="localhost" required/>
            <x-field name="db_port" :label="__('DB port')" value="3306" required/>
            <x-field name="db_database" :label="__('Database name')" required/>
            <x-field name="db_username" :label="__('Database user')" required/>
            <x-field name="db_password" type="password" :label="__('Database password')"/>
        </div>
        <button class="btn-primary">{{ __('Test & save') }}</button>
    </form>

    @if($step >= 2)
    <form method="post" action="{{ route('install.run') }}" class="card p-5 space-y-3" x-data="{busy:false}" @submit="busy=true">@csrf
        <h3 class="font-semibold">৩. {{ __('Company & admin account') }}</h3>
        <div class="grid sm:grid-cols-2 gap-3">
            <x-field name="company_name" :label="__('Company name (English)')" required/>
            <x-field name="company_name_bn" :label="__('Company name (Bangla)')"/>
            <x-field name="admin_name" :label="__('Admin name')" required/>
            <x-field name="admin_email" type="email" :label="__('Admin email')" required/>
            <x-field name="admin_password" type="password" :label="__('Admin password')" required/>
            <x-field name="admin_password_confirmation" type="password" :label="__('Confirm password')" required/>
        </div>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="demo" value="1" class="rounded"> {{ __('Load demo data (2 units, 5 lines, 200 workers, 3 orders)') }}</label>
        <button class="btn-primary" :disabled="busy"><span x-show="!busy">{{ __('Install now') }}</span><span x-show="busy" x-cloak>{{ __('Installing... please wait (1-3 minutes)') }}</span></button>
    </form>
    @endif
</div>
</x-guest-layout>
