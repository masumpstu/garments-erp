<x-app-layout :title="__('New separation')">
    <x-page-header :title="__('New separation')" icon="logout"/>
    <form method="get" class="card p-5 grid md:grid-cols-3 gap-4 items-end">
        <x-field name="employee_id" type="select" searchable :label="__('Employee')" :options="\App\Support\Options::employees()" :value="request('employee_id')" required class="md:col-span-3"/>
        <x-field name="type" type="select" :label="__('Separation type')" :options="\App\Support\Options::enum(\App\Http\Controllers\Hr\SeparationController::TYPES)" :value="request('type', 'resignation')" :empty="false"/>
        <x-field name="notice_date" type="date" :label="__('Notice / application date')" :value="request('notice_date', now()->toDateString())"/>
        <x-field name="last_working_date" type="date" :label="__('Last working day')" :value="request('last_working_date', now()->toDateString())"/>
        <x-field name="notice_given_days" type="number" :label="__('Notice days given')" :value="request('notice_given_days', 0)" :help="__('Resignation: :a days, termination: :b days (from settings)', ['a' => n(setting('notice_days_resignation')), 'b' => n(setting('notice_days_termination'))])"/>
        <button class="btn-light">{{ __('Calculate settlement') }}</button>
    </form>
    @if($preview)
        <div class="card mt-5">
            <div class="p-4 font-semibold">{{ __('Final settlement preview') }} — {{ $emp->label }}</div>
            @include('hr.separations._table', ['c' => $preview])
            <form method="post" action="{{ route('separations.store') }}" class="p-4 border-t border-line space-y-3">@csrf
                @foreach(['employee_id','type','notice_date','last_working_date','notice_given_days'] as $k)<input type="hidden" name="{{ $k }}" value="{{ request($k) }}">@endforeach
                <x-field name="reason" type="textarea" :label="__('Reason / remarks')"/>
                <button class="btn-primary">{{ __('Save separation') }}</button>
            </form>
        </div>
    @endif
</x-app-layout>
