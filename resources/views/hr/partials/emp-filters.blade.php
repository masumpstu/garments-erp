{{-- Reusable employee filter bar. $extra slot appended. --}}
@php $sel = fn($n, $l, $opts) => ['n' => $n, 'l' => $l, 'o' => $opts]; @endphp
@foreach([
    $sel('factory_id', 'Factory', \App\Support\Options::factories()),
    $sel('unit_id', 'Unit', \App\Support\Options::units()),
    $sel('department_id', 'Department', \App\Support\Options::departments()),
    $sel('section_id', 'Section', \App\Support\Options::sections()),
    $sel('line_id', 'Line', \App\Support\Options::lines()),
] as $f)
    @if(count($f['o']) > 0)
    <select name="{{ $f['n'] }}" class="input w-auto max-w-44" onchange="this.form.submit()">
        <option value="">{{ __($f['l']) }}: {{ __('All') }}</option>
        @foreach($f['o'] as $k => $v)<option value="{{ $k }}" @selected(request($f['n']) == $k)>{{ $v }}</option>@endforeach
    </select>
    @endif
@endforeach
