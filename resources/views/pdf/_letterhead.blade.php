@php $co = $company ?? company(); @endphp
<div class="hd">
    @if(setting('logo') && is_file(storage_path('app/public/'.setting('logo'))))<img src="{{ storage_path('app/public/'.setting('logo')) }}" style="height:38px"><br>@endif
    <div class="cn">{{ $co?->name_bn ?: $co?->name }}</div>
    <div class="ad">{{ $co?->address_bn ?: $co?->address }} @if($co?->phone) · {{ __('Phone') }}: {{ bnf($co->phone) }}@endif</div>
</div>
