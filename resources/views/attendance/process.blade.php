<x-app-layout :title="__('Process Attendance')">
    <x-page-header :title="__('Process Attendance')" icon="refresh"/>
    <div class="card card-pad max-w-xl">
        <p class="text-sm text-muted mb-3">{{ __('Builds daily attendance from punches: shift, late, early out, half day, absent, leave, holiday duty and OT. OT is the real time worked after the shift; going over the daily or weekly limit or working without pre-approval only puts a red flag. Manually corrected days are not changed.') }}</p>
        <form method="post" action="{{ route('attendance.process.run') }}" class="grid grid-cols-2 gap-3">@csrf
            <x-field name="from" type="date" label="From" :value="today()->startOfMonth()" required/>
            <x-field name="to" type="date" label="To" :value="today()" required/>
            <div class="col-span-2"><button class="btn-primary">{{ __('Process') }}</button></div>
        </form>
    </div>
</x-app-layout>
