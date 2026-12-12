@php $co = company(); @endphp
<div class="hd">
    @if(setting('logo') && is_file(storage_path('app/public/'.setting('logo'))))<img src="{{ storage_path('app/public/'.setting('logo')) }}" style="height:38px"><br>@endif
    <div class="cn">{{ $co?->name }}</div>
    <div class="ad">{{ $co?->address }} @if($co?->phone) · Phone: {{ $co->phone }}@endif @if($co?->email) · {{ $co->email }}@endif</div>
</div>
