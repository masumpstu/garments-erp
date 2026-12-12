@props(['title', 'sub' => null])
@php $co = \App\Models\Company::find(company_id()); @endphp
<div class="hidden print:block text-center mb-3">
    <div class="text-lg font-bold">{{ $co ? localized_name($co) : setting('app_name') }}</div>
    @if($co?->address)<div class="text-xs">{{ $co->address }}</div>@endif
    <div class="font-semibold mt-1">{{ $title }}</div>
    @if($sub)<div class="text-xs">{{ $sub }}</div>@endif
</div>
