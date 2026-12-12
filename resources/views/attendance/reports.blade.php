<x-app-layout :title="__('Attendance Reports')">
    <x-page-header :title="__('Attendance Reports')" icon="printer"/>
    <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3">
        @foreach(\App\Http\Controllers\Attendance\ReportController::TYPES as $k => [$t, $p])
            <a href="{{ route('attendance.report', $k) }}" class="card card-pad hover:border-primary/40 transition"><x-icon name="printer" class="w-5 h-5 text-primary"/><div class="font-semibold mt-2">{{ __($t) }}</div></a>
        @endforeach
        <a href="{{ route('attendance.job-card') }}" class="card card-pad hover:border-primary/40 transition"><x-icon name="id" class="w-5 h-5 text-primary"/><div class="font-semibold mt-2">{{ __('Job card (monthly, per person)') }}</div></a>
    </div>
</x-app-layout>
