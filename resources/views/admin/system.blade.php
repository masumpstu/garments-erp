<x-app-layout :title="__('System tools')">
    <x-page-header :title="__('System tools')" icon="tool" :subtitle="__('Buttons that do the work of terminal commands on shared hosting.')"/>
    <div class="grid lg:grid-cols-3 gap-5">
        <div class="card p-5 lg:col-span-2">
            <h3 class="font-semibold mb-3">{{ __('Maintenance') }}</h3>
            <div class="grid sm:grid-cols-2 gap-2">
                @foreach($commands as $k => [$label])
                    <form method="post" action="{{ route('system.run', $k) }}">@csrf<button class="btn-light w-full justify-start"><x-icon name="play" class="w-4 h-4"/>{{ __($label) }}</button></form>
                @endforeach
            </div>
            <div class="mt-5 rounded-lg bg-subtle p-4 text-sm">
                <div class="font-semibold mb-1">{{ __('cPanel cron job (every minute)') }}</div>
                <code class="block break-all text-xs">* * * * * /usr/local/bin/php {{ base_path('artisan') }} schedule:run >> /dev/null 2>&1</code>
                <p class="text-muted mt-2 text-xs">{{ __('This runs big payroll batches, attendance processing, alerts and the daily database backup.') }}</p>
            </div>
        </div>
        <div class="card p-5">
            <h3 class="font-semibold mb-3">{{ __('System information') }}</h3>
            <dl class="text-sm space-y-1">@foreach($info as $k => $v)<div class="flex justify-between gap-2"><dt class="text-muted">{{ __($k) }}</dt><dd class="text-right">{{ $v }}</dd></div>@endforeach</dl>
        </div>
        <div class="card p-5 lg:col-span-3">
            <div class="flex items-center justify-between mb-3"><h3 class="font-semibold">{{ __('Database backups') }}</h3>
                <form method="post" action="{{ route('system.backup') }}">@csrf<button class="btn-primary btn-sm"><x-icon name="database" class="w-4 h-4"/>{{ __('Back up now') }}</button></form></div>
            <table class="tbl text-sm"><thead><tr><th>{{ __('File') }}</th><th>{{ __('Size') }}</th><th>{{ __('Time') }}</th><th></th></tr></thead><tbody>
                @forelse($backups as $b)<tr><td>{{ $b->getFilename() }}</td><td>{{ n(round($b->getSize() / 1024)) }} KB</td><td>{{ fdate(\Carbon\Carbon::createFromTimestamp($b->getMTime()), 'd M Y h:i A', false) }}</td>
                    <td class="text-right"><a data-no-transition href="{{ route('system.backup.download', $b->getFilename()) }}" class="btn-light btn-sm"><x-icon name="download" class="w-3.5 h-3.5"/></a>
                        <form method="post" action="{{ route('system.backup.delete', $b->getFilename()) }}" class="inline">@csrf @method('delete')<button class="btn-light btn-sm text-red-600"><x-icon name="trash" class="w-3.5 h-3.5"/></button></form></td></tr>
                @empty<tr><td colspan="4" class="text-muted text-center py-6">{{ __('No backups yet.') }}</td></tr>@endforelse
            </tbody></table>
        </div>
    </div>
</x-app-layout>
