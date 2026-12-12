<x-app-layout :title="__('Import / Device Data')">
    <x-page-header :title="__('Import / Device Data')" icon="upload"/>
    <div class="grid lg:grid-cols-2 gap-4">
        <div class="card card-pad">
            <h3 class="font-semibold mb-2">{{ __('Upload a CSV / Excel file') }}</h3>
            <p class="text-sm text-muted mb-3">{{ __('Two layouts are accepted: one row per punch (card_no, punch_time) as exported by ZKTeco and similar devices, or one row per day (card_no, date, in_time, out_time).') }}</p>
            <form method="post" action="{{ route('attendance.import.store') }}" enctype="multipart/form-data" class="space-y-3">@csrf
                <input type="file" name="file" accept=".csv,.txt,.xlsx" required class="input">
                <label class="inline-flex items-center gap-2 text-sm"><input type="hidden" name="process" value="0"><input type="checkbox" name="process" value="1" checked> {{ __('Process attendance for these dates right away') }}</label>
                <div class="flex gap-2"><button class="btn-primary">{{ __('Import') }}</button><a href="{{ route('attendance.template') }}" class="btn-light">{{ __('Download template') }}</a></div>
            </form>
        </div>
        <div class="card card-pad">
            <h3 class="font-semibold mb-2">{{ __('Live push from devices (API)') }}</h3>
            <p class="text-sm text-muted mb-2">{{ __('Add each machine under Devices to get its token. The device middleware or a small sync script sends punches to:') }}</p>
            <pre class="text-xs bg-surface-2 rounded-lg p-3 overflow-auto">POST {{ url('/api/attendance/push') }}
X-Device-Token: &lt;device token&gt;
Content-Type: application/json

{"punches":[{"card_no":"900012","time":"{{ now()->format('Y-m-d') }} 07:58:10"}]}</pre>
            <p class="text-xs text-muted mt-2">{{ __('Plain text also works, one punch per line: card_no,YYYY-MM-DD HH:MM:SS. Punches are processed every hour by the scheduler (cPanel cron).') }}</p>
            @if(can('attendance.edit'))<a href="{{ route('res.index', 'attendance-devices') }}" class="btn-light btn-sm mt-3">{{ __('Devices') }}</a>@endif
        </div>
    </div>
    <div class="card mt-4">
        <div class="p-3 font-semibold border-b border-line">{{ __('Recent punch data') }}</div>
        <div class="table-wrap"><table class="tbl"><thead><tr><th>{{ __('Date') }}</th><th>{{ __('Punches') }}</th><th>{{ __('Unknown card') }}</th></tr></thead>
            <tbody>@forelse($recent as $x)<tr><td>{{ fdate($x->d) }}</td><td>{{ n($x->c) }}</td><td>{{ $x->unknown ? n($x->unknown) : '' }}</td></tr>@empty<tr><td colspan="3" class="text-center text-muted py-6">{{ __('No records found.') }}</td></tr>@endforelse</tbody></table></div>
    </div>
</x-app-layout>
