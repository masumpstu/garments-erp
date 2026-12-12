<x-app-layout :title="__('Request correction')">
    <x-page-header :title="__('Request correction')" icon="edit" :subtitle="__('A correction changes attendance only after another authorised person approves it. Old and new values are kept in the audit log.')"/>
    <form method="post" action="{{ route('attendance.corrections.store') }}" class="card card-pad grid md:grid-cols-3 gap-4 max-w-4xl">@csrf
        <x-field class="md:col-span-2" name="employee_id" type="select" label="Employee" :options="\App\Support\Options::employees()" :value="$employee?->id" searchable required/>
        <x-field name="date" type="date" label="Date" :value="request('date', today()->toDateString())" required/>
        @if($day)<div class="md:col-span-3 text-sm bg-surface-2 rounded-lg p-3">{{ __('Now') }}: {{ ftime($day->in_time) }} – {{ ftime($day->out_time) }} · {{ label($day->status) }} · {{ __('OT') }} {{ hm($day->ot_minutes) }}</div>@endif
        <x-field name="new_in" type="time" label="Correct in time" :value="$day?->in_time?->format('H:i')"/>
        <x-field name="new_out" type="time" label="Correct out time" :value="$day?->out_time?->format('H:i')"/>
        <x-field name="out_next_day" type="checkbox" label="Out time is on the next day"/>
        <x-field name="new_status" type="select" label="Status (leave blank to calculate)" :options="collect(\App\Services\AttendanceService::STATUSES)->mapWithKeys(fn($s) => [$s => label($s)])->all()"/>
        <x-field class="md:col-span-2" name="reason" type="textarea" label="Reason (required)" required/>
        <div class="md:col-span-3"><button class="btn-primary">{{ __('Submit for approval') }}</button></div>
    </form>
</x-app-layout>
