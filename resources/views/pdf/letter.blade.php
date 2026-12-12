@include('pdf._style')
@include('pdf._letterhead')
<table width="100%"><tr><td>{{ __('Ref') }}: {{ bnf($ref ?? '') }}</td><td class="r">{{ __('Date') }}: {{ bnf($date->format('d/m/Y')) }}</td></tr></table>
<h2>{{ $title }}</h2>
@if(!empty($to))<p>{!! nl2br(e($to)) !!}</p>@endif
<div style="text-align:justify">{!! nl2br(e($body)) !!}</div>
<table class="sig"><tr><td></td><td></td><td><span>{{ $signatory ?? 'কর্তৃপক্ষের স্বাক্ষর' }}</span></td></tr></table>
@if(!empty($copyTo))<p style="font-size:9pt;margin-top:20px">অনুলিপি: {{ $copyTo }}</p>@endif
