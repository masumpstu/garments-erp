@php use App\Support\Options; @endphp
<x-app-layout :title="__('New HR action')">
    <x-page-header :title="__('New HR action')" icon="file"/>
    <form method="get" class="card p-4 mb-4 flex flex-wrap gap-3 items-end">
        <x-field name="employee_id" type="select" searchable :label="__('Employee')" :options="Options::employees()" :value="$emp?->id" class="flex-1 min-w-64"/>
        <x-field name="type" type="select" :label="__('Action')" :options="Options::enum(\App\Http\Controllers\Hr\HrActionController::TYPES)" :value="$type" :empty="false"/>
        <button class="btn-light">{{ __('Continue') }}</button>
    </form>
    @if($emp)
    <form method="post" action="{{ route('hr-actions.store') }}" class="card p-5 space-y-4">@csrf
        <input type="hidden" name="employee_id" value="{{ $emp->id }}"><input type="hidden" name="type" value="{{ $type }}">
        <div class="text-sm bg-subtle rounded-lg p-3">{{ $emp->label }} · {{ $emp->designation?->label }} · {{ __('Joining') }} {{ fdate($emp->joining_date, null, false) }}
            @if($salary) · {{ __('Gross') }} {{ money($salary->gross, 0) }} · {{ __('Basic') }} {{ money($salary->basic, 0) }}@endif</div>
        <div class="grid md:grid-cols-3 gap-4">
            <x-field name="effective_date" type="date" :label="__('Effective date')" :value="$type === 'confirmation' ? ($emp->probation_end_date?->copy()->addDay() ?? now()) : now()" required/>
            <x-field name="reference_no" :label="__('Reference no')" :help="__('Empty = automatic')"/>
            @if($type === 'promotion')
                <x-field name="designation_id" type="select" searchable :label="__('New designation')" :options="Options::designations()" required/>
                <x-field name="wage_grade_id" type="select" :label="__('New grade')" :options="Options::grades()"/>
                <x-field name="new_gross" type="number" :label="__('New gross salary')"/>
            @elseif($type === 'increment')
                <x-field name="increase_pct" type="number" :label="__('Increase % of basic')" :value="setting('increment_percent')"/>
                <x-field name="increase" type="number" :label="__('Or fixed amount on basic (Tk)')"/>
            @elseif($type === 'transfer')
                <x-field name="factory_id" type="select" :label="__('Factory')" :options="Options::factories()" :value="$emp->factory_id"/>
                <x-field name="unit_id" type="select" :label="__('Unit')" :options="Options::units()" :value="$emp->unit_id"/>
                <x-field name="department_id" type="select" :label="__('Department')" :options="Options::departments()" :value="$emp->department_id"/>
                <x-field name="section_id" type="select" :label="__('Section')" :options="Options::sections()" :value="$emp->section_id"/>
                <x-field name="line_id" type="select" :label="__('Line')" :options="Options::lines()" :value="$emp->line_id"/>
            @elseif(in_array($type, ['showcause', 'warning']))
                <x-field name="allegation" type="textarea" :label="__('Allegation / reason')" required class="md:col-span-3"/>
            @endif
        </div>
        <x-field name="letter_body" type="textarea" :label="__('Letter text (leave empty for the standard Bangla text)')"/>
        <button class="btn-primary">{{ __('Save') }}</button>
    </form>
    @endif
</x-app-layout>
