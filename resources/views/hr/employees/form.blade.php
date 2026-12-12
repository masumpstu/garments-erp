@php
    use App\Support\Options;
    $grades = \App\Models\WageGrade::with('versions')->orderBy('sort')->get();
    $gradeGross = $grades->mapWithKeys(fn($g) => [$g->id => (float) ($g->currentVersion()?->gross ?? 0)]);
    $tabs = ['personal' => 'Personal', 'job' => 'Job', 'salary' => 'Salary & payment', 'nominee' => 'Nominee', 'education' => 'Education & experience'];
@endphp
<x-app-layout :title="$e->exists ? __('Edit employee') : __('New employee')">
    <x-page-header :title="$e->exists ? __('Edit employee').': '.$e->display_name : __('New employee')" icon="user"/>
    <form method="post" enctype="multipart/form-data" action="{{ $e->exists ? route('employees.update', $e) : route('employees.store') }}" x-data="{ tab: '{{ $errors->has('dob') ? 'personal' : 'personal' }}' }">
        @csrf @if($e->exists) @method('put') @endif
        @if($errors->any())<div class="card p-3 mb-4 text-sm text-red-700">@foreach($errors->all() as $er)<div>{{ $er }}</div>@endforeach</div>@endif
        <div class="flex flex-wrap gap-1 mb-4">
            @foreach($tabs as $k => $l)<button type="button" @click="tab='{{ $k }}'" :class="tab==='{{ $k }}' ? 'btn-primary' : 'btn-light'" class="btn-sm">{{ __($l) }}</button>@endforeach
        </div>

        <div class="card p-5" x-show="tab==='personal'">
            <div class="grid md:grid-cols-3 gap-4">
                <x-field name="employee_code" :label="__('Employee ID')" :value="$e->employee_code" required/>
                <x-field name="punch_card_no" :label="__('Punch card no')" :value="$e->punch_card_no" :help="__('Number used by the attendance device')"/>
                <x-field name="photo" type="image" :label="__('Photo')" :value="$e->photo"/>
                <x-field name="name" :label="__('Name (English)')" :value="$e->name" required/>
                <x-field name="name_bn" :label="__('Name (Bangla)')" :value="$e->name_bn"/>
                <x-field name="gender" type="select" :label="__('Gender')" :value="$e->gender" :options="Options::enum(['female','male','other'])" :empty="false" required/>
                <x-field name="father_name" :label="__('Father\'s name')" :value="$e->father_name"/>
                <x-field name="mother_name" :label="__('Mother\'s name')" :value="$e->mother_name"/>
                <x-field name="spouse_name" :label="__('Spouse\'s name')" :value="$e->spouse_name"/>
                <x-field name="dob" type="date" :label="__('Date of birth')" :value="$e->dob" required :help="__('Joining is blocked if age is under :n on the joining date', ['n' => n(setting('min_age'))])"/>
                <x-field name="nid" :label="__('NID')" :value="$e->nid"/>
                <x-field name="birth_cert_no" :label="__('Birth certificate no')" :value="$e->birth_cert_no"/>
                <x-field name="blood_group" type="select" :label="__('Blood group')" :value="$e->blood_group" :options="array_combine($bg = ['A+','A-','B+','B-','O+','O-','AB+','AB-'], $bg)"/>
                <x-field name="religion" type="select" :label="__('Religion')" :value="$e->religion" :options="Options::enum(['islam','hinduism','buddhism','christianity','other'])"/>
                <x-field name="marital_status" type="select" :label="__('Marital status')" :value="$e->marital_status" :options="Options::enum(['single','married','widowed','divorced'])"/>
                <x-field name="phone" :label="__('Mobile')" :value="$e->phone"/>
                <x-field name="email" type="email" :label="__('Email')" :value="$e->email"/>
                <div></div>
                <x-field name="present_address" type="textarea" :label="__('Present address')" :value="$e->present_address" class="md:col-span-1"/>
                <x-field name="permanent_address" type="textarea" :label="__('Permanent address')" :value="$e->permanent_address"/>
            </div>
        </div>

        <div class="card p-5" x-show="tab==='job'" x-cloak>
            <div class="grid md:grid-cols-3 gap-4">
                <x-field name="joining_date" type="date" :label="__('Joining date')" :value="$e->joining_date" required/>
                <x-field name="employee_type" type="select" :label="__('Employee type')" :value="$e->employee_type" :options="['worker' => __('Worker'), 'staff' => __('Staff')]" :empty="false"/>
                <x-field name="status" type="select" :label="__('Status')" :value="$e->status" :options="Options::enum(['probation','active','separated'])" :empty="false"/>
                <x-field name="factory_id" type="select" :label="__('Factory')" :value="$e->factory_id" :options="Options::factories()"/>
                <x-field name="unit_id" type="select" :label="__('Unit')" :value="$e->unit_id" :options="Options::units()"/>
                <x-field name="department_id" type="select" :label="__('Department')" :value="$e->department_id" :options="Options::departments()"/>
                <x-field name="section_id" type="select" :label="__('Section')" :value="$e->section_id" :options="Options::sections()"/>
                <x-field name="line_id" type="select" :label="__('Line')" :value="$e->line_id" :options="Options::lines()"/>
                <x-field name="designation_id" type="select" searchable :label="__('Designation')" :value="$e->designation_id" :options="Options::designations()"/>
                <x-field name="shift_id" type="select" :label="__('Shift')" :value="$e->shift_id" :options="Options::shifts()"/>
                <x-field name="probation_end_date" type="date" :label="__('Probation ends')" :value="$e->probation_end_date" :help="__('Empty = calculated from settings')"/>
                <x-field name="confirmation_date" type="date" :label="__('Confirmation date')" :value="$e->confirmation_date"/>
            </div>
        </div>

        <div class="card p-5" x-show="tab==='salary'" x-cloak x-data='{ grades: @json($gradeGross), grade: "{{ old('wage_grade_id', $e->wage_grade_id) }}", gross: "{{ old('gross', $salary?->gross) }}", custom: {{ $salary && $salary->source === 'custom' ? 'true' : 'false' }} }'>
            <div class="grid md:grid-cols-3 gap-4">
                <div><label class="label">{{ __('Wage grade') }}</label>
                    <select name="wage_grade_id" x-model="grade" @change="if(grades[grade]) gross = grades[grade]" class="input"><option value="">— {{ __('Select') }} —</option>@foreach($grades as $g)<option value="{{ $g->id }}">{{ $g->label }} @if($g->currentVersion()) ({{ money($g->currentVersion()->gross) }}) @endif</option>@endforeach</select></div>
                <x-field name="salary_type" type="select" :label="__('Salary type')" :value="$e->salary_type" :options="['fixed' => __('Fixed monthly'), 'piece' => __('Piece rate')]" :empty="false"/>
                <div><label class="label">{{ __('Gross salary (monthly)') }}</label><input type="number" step="0.01" name="gross" x-model="gross" class="input"></div>
                @if($e->exists)<x-field name="salary_effective" type="date" :label="__('Salary effective from')" :value="$salary?->effective_from" :help="__('Use a new date to keep old months on the old salary')"/>@endif
            </div>
            <label class="flex items-center gap-2 text-sm mt-4"><input type="checkbox" x-model="custom" class="rounded"> {{ __('Custom salary breakdown (staff)') }}</label>
            <div class="grid md:grid-cols-6 gap-3 mt-3" x-show="custom" x-cloak>
                @foreach(['basic' => 'Basic', 'house_rent' => 'House rent', 'medical' => 'Medical', 'conveyance' => 'Conveyance', 'food' => 'Food', 'other' => 'Other'] as $k => $l)
                    <div><label class="label">{{ __($l) }}</label><input type="number" step="0.01" :name="custom ? '{{ $k }}' : ''" value="{{ old($k, $salary?->$k) }}" class="input"></div>
                @endforeach
            </div>
            <p class="text-xs text-muted mt-2" x-show="!custom">{{ __('Basic, house rent and allowances are split from the grade (or from the auto-split settings when the grade has no verified split).') }}</p>
            @if($salary)<div class="mt-3 text-sm bg-subtle rounded-lg p-3">{{ __('Current') }}: {{ __('Gross') }} {{ money($salary->gross) }} · {{ __('Basic') }} {{ money($salary->basic) }} · {{ __('House rent') }} {{ money($salary->house_rent) }} · {{ __('Medical') }} {{ money($salary->medical) }} · {{ __('Conveyance') }} {{ money($salary->conveyance) }} · {{ __('Food') }} {{ money($salary->food) }}</div>@endif
            <hr class="my-5 border-line">
            <div class="grid md:grid-cols-3 gap-4">
                <x-field name="payment_method" type="select" :label="__('Payment method')" :value="$e->payment_method" :options="['cash' => __('Cash'), 'bank' => __('Bank'), 'bkash' => 'bKash', 'nagad' => 'Nagad', 'rocket' => 'Rocket']" :empty="false"/>
                <x-field name="mobile_bank_no" :label="__('bKash / Nagad / Rocket no')" :value="$e->mobile_bank_no"/>
                <x-field name="bank_name" :label="__('Bank name')" :value="$e->bank_name"/>
                <x-field name="bank_branch" :label="__('Branch')" :value="$e->bank_branch"/>
                <x-field name="bank_account" :label="__('Account no')" :value="$e->bank_account"/>
                <x-field name="tax_monthly" type="number" :label="__('Monthly tax (staff)')" :value="$e->tax_monthly"/>
                <x-field name="stamp_applicable" type="checkbox" :label="__('Deduct revenue stamp')" :value="$e->stamp_applicable"/>
            </div>
        </div>

        <div class="card p-5" x-show="tab==='nominee'" x-cloak>
            <div class="grid md:grid-cols-3 gap-4">
                <x-field name="nominee_name" :label="__('Nominee name')" :value="$e->nominee_name"/>
                <x-field name="nominee_relation" :label="__('Relation')" :value="$e->nominee_relation"/>
                <x-field name="nominee_nid" :label="__('Nominee NID')" :value="$e->nominee_nid"/>
                <x-field name="nominee_phone" :label="__('Nominee mobile')" :value="$e->nominee_phone"/>
                <x-field name="nominee_share_pct" type="number" :label="__('Share %')" :value="$e->nominee_share_pct ?? 100"/>
            </div>
        </div>

        <div class="card p-5 space-y-6" x-show="tab==='education'" x-cloak>
            @foreach(['education' => ['exam' => 'Exam / degree', 'institute' => 'Institute', 'year' => 'Year', 'result' => 'Result'], 'experience' => ['company' => 'Company', 'designation' => 'Designation', 'from' => 'From', 'to' => 'To']] as $key => $cols)
                <div x-data='{ rows: @json(old($key, $e->$key ?: [[]])) }'>
                    <h3 class="font-semibold mb-2">{{ __(ucfirst($key)) }}</h3>
                    <template x-for="(row, i) in rows" :key="i">
                        <div class="grid grid-cols-2 md:grid-cols-5 gap-2 mb-2">
                            @foreach($cols as $c => $cl)<input class="input" :name="`{{ $key }}[${i}][{{ $c }}]`" x-model="row.{{ $c }}" placeholder="{{ __($cl) }}">@endforeach
                            <button type="button" class="btn-light btn-sm text-red-600" @click="rows.splice(i,1)"><x-icon name="trash" class="w-4 h-4"/></button>
                        </div>
                    </template>
                    <button type="button" class="btn-light btn-sm" @click="rows.push({})"><x-icon name="plus" class="w-4 h-4"/>{{ __('Add row') }}</button>
                </div>
            @endforeach
        </div>

        <div class="mt-5 flex gap-2"><button class="btn-primary">{{ __('Save') }}</button><a href="{{ $e->exists ? route('employees.show', $e) : route('employees.index') }}" class="btn-light">{{ __('Cancel') }}</a></div>
    </form>
</x-app-layout>
