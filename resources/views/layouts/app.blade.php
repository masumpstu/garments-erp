<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" data-bn-digits="{{ use_bn_digits() ? '1' : '0' }}">
<head>
    @include('partials.head')
    <title>{{ isset($title) ? $title.' — ' : '' }}{{ app()->getLocale() === 'bn' ? setting('app_name_bn') : setting('app_name') }}</title>
    @stack('head')
</head>
<body class="min-h-screen" x-data="{ side: false }">
@php $menu = \App\Support\Menu::forUser(auth()->user()); $cur = request()->url(); @endphp
<div class="flex min-h-screen">
    {{-- sidebar --}}
    <div class="fixed inset-0 bg-black/30 z-30 lg:hidden no-print" x-show="side" x-cloak @click="side=false" x-transition.opacity></div>
    <aside class="no-print fixed lg:sticky top-0 z-40 h-screen w-72 shrink-0 bg-surface border-r border-line flex flex-col transition-transform lg:translate-x-0"
           :class="side ? 'translate-x-0' : '-translate-x-full'">
        <div class="h-16 flex items-center gap-3 px-5 border-b border-line">
            @if(setting('logo'))
                <img src="{{ asset('storage/'.setting('logo')) }}" alt="" class="h-9 w-auto">
            @else
                <div class="h-9 w-9 rounded-xl bg-primary text-white grid place-items-center font-heading font-semibold">{{ mb_substr(company()?->short_code ?: 'G', 0, 2) }}</div>
            @endif
            <div class="min-w-0">
                <div class="font-heading font-semibold truncate">{{ app()->getLocale() === 'bn' ? setting('app_name_bn') : setting('app_name') }}</div>
                <div class="text-xs text-muted truncate">{{ localized_name(company()) }}</div>
            </div>
        </div>
        <nav class="flex-1 overflow-y-auto thin-scroll px-3 py-4 space-y-1">
            @foreach($menu as $gi => $g)
                @php $open = collect($g['items'])->contains(fn($i) => str_starts_with($cur, route($i[1], $i[2]))); @endphp
                @if(count($menu) > 1 && count($g['items']) > 1)
                    <div x-data="{ o: {{ $open ? 'true' : 'false' }} }">
                        <button type="button" @click="o=!o" class="w-full flex items-center gap-2.5 px-3 py-2 text-xs uppercase tracking-wide text-muted font-semibold hover:text-ink">
                            <x-icon :name="$g['icon']" class="w-4 h-4"/> <span class="flex-1 text-left">{{ __($g['label']) }}</span>
                            <x-icon name="chevron-down" class="w-4 h-4 transition" ::class="o ? 'rotate-180' : ''"/>
                        </button>
                        <div x-show="o" x-collapse.duration.200ms x-cloak class="space-y-0.5 mb-2">
                            @foreach($g['items'] as $it)
                                @php $url = route($it[1], $it[2]); @endphp
                                <a href="{{ $url }}" class="nav-link pl-5 {{ $cur === $url || (str_starts_with($cur, $url.'/') ) ? 'active' : '' }}"><x-icon :name="$it[3]" class="w-4 h-4 opacity-70"/> {{ __($it[0]) }}</a>
                            @endforeach
                        </div>
                    </div>
                @else
                    @foreach($g['items'] as $it)
                        @php $url = route($it[1], $it[2]); @endphp
                        <a href="{{ $url }}" class="nav-link {{ $cur === $url ? 'active' : '' }}"><x-icon :name="$it[3]" class="w-4 h-4 opacity-70"/> {{ __($it[0]) }}</a>
                    @endforeach
                @endif
            @endforeach
        </nav>
        <div class="p-3 border-t border-line text-xs text-muted">v{{ config('erp.version') }}</div>
    </aside>

    <div class="flex-1 min-w-0 flex flex-col">
        {{-- topbar --}}
        <header class="no-print sticky top-0 z-20 h-16 bg-surface/90 backdrop-blur border-b border-line flex items-center gap-2 px-3 md:px-6">
            <button class="lg:hidden btn-light btn-sm" @click="side=true" aria-label="{{ __('Menu') }}"><x-icon name="menu"/></button>
            <div class="flex-1 min-w-0">
                <div class="font-heading font-semibold truncate">{{ $title ?? '' }}</div>
                <div class="hidden md:block text-xs text-muted">{{ fdate(now(), 'l, d F Y', true) }}</div>
            </div>
            <div class="hidden sm:flex items-center rounded-lg border border-line overflow-hidden text-xs" title="{{ __('Font size') }}">
                <button class="px-2 py-1.5 hover:bg-subtle" onclick="fontScale(-1)">A-</button>
                <button class="px-2 py-1.5 hover:bg-subtle border-x border-line" onclick="fontScale(0)">A</button>
                <button class="px-2 py-1.5 hover:bg-subtle" onclick="fontScale(1)">A+</button>
            </div>
            <a href="{{ route('pref.numerals') }}" class="btn-light btn-sm" title="{{ __('Bangla / English numerals') }}">{{ use_bn_digits() ? '১২৩' : '123' }}</a>
            <a href="{{ route('pref.locale', app()->getLocale() === 'bn' ? 'en' : 'bn') }}" class="btn-light btn-sm"><x-icon name="globe" class="w-4 h-4"/>{{ app()->getLocale() === 'bn' ? 'EN' : 'বাং' }}</a>
            <button class="btn-light btn-sm" onclick="toggleDark()" title="{{ __('Dark mode') }}"><x-icon name="moon" class="w-4 h-4 dark:hidden"/><x-icon name="sun" class="w-4 h-4 hidden dark:block"/></button>
            @if(auth()->user()->isSuperAdmin() && \App\Models\Company::count() > 1)
                <form method="post" action="{{ route('pref.company') }}" class="hidden md:block">@csrf
                    <select name="company_id" class="input py-1 text-xs" onchange="this.form.submit()">
                        @foreach(\App\Models\Company::orderBy('name')->get() as $c)
                            <option value="{{ $c->id }}" @selected($c->id == company_id())>{{ localized_name($c) }}</option>
                        @endforeach
                    </select>
                </form>
            @endif
            @php $__alerts = \App\Services\AlertService::forUser(); @endphp
            <div class="relative" x-data="{ o:false }" @click.outside="o=false">
                <button class="btn-light btn-sm relative" @click="o=!o" title="{{ __('Alerts') }}"><x-icon name="bell" class="w-4 h-4"/>
                    @if($__alerts->isNotEmpty())<span class="absolute -top-1 -right-1 min-w-4 h-4 px-1 rounded-full text-[10px] leading-4 text-white {{ $__alerts->contains('level', 'danger') ? 'bg-red-600' : 'bg-amber-500' }}">{{ bn_digits($__alerts->count()) }}</span>@endif
                </button>
                <div x-show="o" x-cloak x-transition class="absolute right-0 mt-2 w-80 max-w-[90vw] card p-1.5 text-sm max-h-[70vh] overflow-y-auto thin-scroll">
                    @forelse($__alerts as $al)
                        <a href="{{ $al['url'] }}" class="flex gap-2 rounded-lg px-2 py-2 hover:bg-subtle">
                            <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full {{ ['danger' => 'bg-red-600', 'warning' => 'bg-amber-500', 'info' => 'bg-sky-500'][$al['level']] }}"></span>
                            <span class="min-w-0"><span class="block font-medium">{{ $al['title'] }} <span class="text-muted">({{ n($al['count']) }})</span></span>@if($al['detail'])<span class="block text-xs text-muted truncate">{{ $al['detail'] }}</span>@endif</span>
                        </a>
                    @empty
                        <div class="px-3 py-4 text-center text-muted">{{ __('Nothing needs attention right now.') }}</div>
                    @endforelse
                </div>
            </div>
            <div class="relative" x-data="{ o:false }" @click.outside="o=false">
                <button class="flex items-center gap-2 rounded-lg px-2 py-1 hover:bg-subtle" @click="o=!o">
                    <span class="h-8 w-8 rounded-full bg-primary-soft text-primary grid place-items-center font-semibold">{{ mb_substr(auth()->user()->name, 0, 1) }}</span>
                    <span class="hidden md:block text-sm text-left leading-tight"><span class="block">{{ auth()->user()->name }}</span><span class="text-xs text-muted">{{ __(auth()->user()->role?->name ?? '') }}</span></span>
                </button>
                <div x-show="o" x-cloak x-transition class="absolute right-0 mt-2 w-52 card p-1.5 text-sm">
                    <a href="{{ route('profile') }}" class="nav-link"><x-icon name="user" class="w-4 h-4"/>{{ __('My Profile') }}</a>
                    <form method="post" action="{{ route('logout') }}">@csrf<button class="nav-link w-full"><x-icon name="logout" class="w-4 h-4"/>{{ __('Logout') }}</button></form>
                </div>
            </div>
        </header>

        <main class="flex-1 p-3 md:p-6 page-enter">
            @if(session('ok'))
                <div class="mb-4 rounded-lg border border-green-200 bg-green-50 text-green-800 dark:bg-green-950 dark:text-green-200 dark:border-green-900 px-4 py-2.5 text-sm flex items-center gap-2" x-data="{s:true}" x-show="s"><x-icon name="check-circle" class="w-4 h-4"/><span class="flex-1">{{ session('ok') }}</span><button @click="s=false"><x-icon name="x" class="w-4 h-4"/></button></div>
            @endif
            @if(session('err'))
                <div class="mb-4 rounded-lg border border-red-200 bg-red-50 text-red-800 dark:bg-red-950 dark:text-red-200 dark:border-red-900 px-4 py-2.5 text-sm flex items-center gap-2"><x-icon name="alert" class="w-4 h-4"/>{{ session('err') }}</div>
            @endif
            @if($errors->any())
                <div class="mb-4 rounded-lg border border-red-200 bg-red-50 text-red-800 dark:bg-red-950 dark:text-red-200 dark:border-red-900 px-4 py-2.5 text-sm">
                    <ul class="list-disc pl-5">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                </div>
            @endif
            {{ $slot }}
        </main>
    </div>
</div>
@stack('scripts')
</body>
</html>
