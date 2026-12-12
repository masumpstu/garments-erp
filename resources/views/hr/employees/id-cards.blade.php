<x-guest-layout :title="__('ID Cards')">
<style>
 .idc{width:54mm;height:86mm;border:1px solid #d6d3d1;border-radius:3mm;overflow:hidden;background:#fff;color:#1f2937;display:flex;flex-direction:column;break-inside:avoid;font-size:9pt;line-height:1.35}
 .idc .top{background:var(--c-primary);color:#fff;padding:2mm 3mm;text-align:center}
 .idc svg{max-width:100%}
 @media print{ .noprint{display:none} body{background:#fff} @page{margin:6mm} }
</style>
<div class="p-6">
    <div class="noprint mb-4 flex flex-wrap gap-2 items-center">
        <form class="flex flex-wrap gap-2" method="get">
            <input type="hidden" name="print" value="1">
            @include('hr.partials.emp-filters')
            <button class="btn-light btn-sm">{{ __('Load') }}</button>
        </form>
        <button onclick="window.print()" class="btn-primary btn-sm"><x-icon name="printer" class="w-4 h-4"/>{{ __('Print') }} ({{ n($rows->count()) }})</button>
        <a href="{{ route('employees.index') }}" class="btn-light btn-sm">{{ __('Back') }}</a>
    </div>
    @if($rows->isEmpty())<p class="text-muted noprint">{{ __('Select employees from the employee list, or choose a line/section above and press Load.') }}</p>@endif
    <div class="flex flex-wrap gap-3">
    @foreach($rows as $e)
        <div class="idc">
            <div class="top"><div style="font-weight:600">{{ company()?->name_bn ?: company()?->name }}</div><div style="font-size:7pt;opacity:.9">{{ __('Employee ID card') }}</div></div>
            <div style="text-align:center;padding:2mm">
                @if($e->photo)<img src="{{ $e->photoUrl() }}" style="width:22mm;height:26mm;object-fit:cover;border-radius:2mm;margin:auto">@else<div style="width:22mm;height:26mm;margin:auto;border-radius:2mm;background:#f1f5f9"></div>@endif
                <div style="font-weight:700;font-size:10.5pt;margin-top:1mm">{{ $e->name_bn ?: $e->name }}</div>
                <div>{{ $e->designation?->name_bn ?: $e->designation?->name }}</div>
            </div>
            <div style="padding:0 3mm;font-size:8pt">
                <div>{{ __('ID') }}: <b>{{ bnf($e->employee_code) }}</b> &nbsp; {{ __('Joining') }}: {{ bnf($e->joining_date->format('d-m-Y')) }}</div>
                <div>{{ __('Department') }}: {{ $e->department?->name_bn ?: $e->department?->name }} {{ $e->line ? '· '.($e->line->name_bn ?: $e->line->name) : '' }}</div>
                <div>{{ __('Blood') }}: {{ $e->blood_group ?: '—' }}</div>
            </div>
            <div style="margin-top:auto;padding:2mm 3mm;display:flex;align-items:flex-end;justify-content:space-between;gap:2mm">
                <div style="flex:1">{!! barcode_svg($e->employee_code, 26, 1.1) !!}</div>
                <div style="width:15mm">{!! qr_svg('EMP:'.$e->employee_code.'|'.$e->name) !!}</div>
            </div>
        </div>
    @endforeach
    </div>
</div>
</x-guest-layout>
