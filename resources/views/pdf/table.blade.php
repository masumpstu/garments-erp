@include('pdf._style')
@include('pdf._letterhead')
<h2>{{ $title }}</h2>
<div style="text-align:center;font-size:10pt;margin-bottom:6px">{{ $sub }}</div>
<table class="t">
    <thead><tr><th>#</th>@foreach($headers as $h)<th>{{ $h }}</th>@endforeach</tr></thead>
    <tbody>@foreach($rows as $i => $row)<tr><td>{{ bnf($i + 1) }}</td>@foreach($row as $c)<td>{{ $c }}</td>@endforeach</tr>@endforeach</tbody>
    @if($foot)<tfoot><tr style="font-weight:bold"><td></td>@foreach($foot as $c)<td>{{ $c }}</td>@endforeach</tr></tfoot>@endif
</table>
<table class="sig"><tr><td><span>{{ __("Prepared by") }}</span></td><td><span>{{ __("Checked by") }}</span></td><td><span>{{ __("Approved by") }}</span></td></tr></table>
