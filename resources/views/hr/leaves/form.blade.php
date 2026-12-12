<x-app-layout :title="__('New leave application')">
    <x-page-header :title="__('New leave application')" icon="calendar"/>
    <form method="get" class="card p-4 mb-4 flex flex-wrap gap-3 items-end">
        <x-field name="employee_id" type="select" searchable :label="__('Employee')" :options="\App\Support\Options::employees()" :value="$emp?->id" class="flex-1 min-w-64"/>
        <button class="btn-light">{{ __('Show balance') }}</button>
    </form>
    @if($emp)
        <div class="grid grid-cols-2 sm:grid-cols-5 gap-3 mb-4">
            @foreach($balances as $b)<div class="card p-3"><div class="text-xs text-muted">{{ $b['type']->label }}</div><div class="text-xl font-semibold">{{ n($b['balance']) }}</div><div class="text-xs text-muted">{{ $b['eligible'] ? __('used').' '.n($b['used']).' / '.n($b['entitled']) : __('Not eligible') }}</div></div>@endforeach
        </div>
        <form method="post" enctype="multipart/form-data" action="{{ route('leaves.store') }}" class="card p-5 space-y-4">@csrf
            <input type="hidden" name="employee_id" value="{{ $emp->id }}">
            @if($errors->any())<div class="text-sm text-red-700">@foreach($errors->all() as $er)<div>{{ $er }}</div>@endforeach</div>@endif
            <div class="grid md:grid-cols-3 gap-4">
                <x-field name="leave_type_id" type="select" :label="__('Leave type')" :options="\App\Support\Options::leaveTypes()" required/>
                <x-field name="from_date" type="date" :label="__('From')" :value="now()" required/>
                <x-field name="to_date" type="date" :label="__('To')" :value="now()" required/>
                <x-field name="reason" type="textarea" :label="__('Reason')" class="md:col-span-2"/>
                <x-field name="document" type="file" :label="__('Medical certificate / document')"/>
            </div>
            <button class="btn-primary">{{ __('Submit') }}</button>
        </form>
    @endif
</x-app-layout>
