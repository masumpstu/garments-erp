@include('pdf._style')
@include('pdf._letterhead')
<h2>{{ $run->title }}</h2>
<div style="text-align:center;font-size:10pt;margin-bottom:6px">{{ fdate($run->festival_date) }} · {{ bnf($run->percent) }}% {{ __($run->basis === 'gross' ? 'Gross' : 'Basic') }}</div>
<table class="t">
    <thead><tr><th>#</th><th>{{ __('ID') }}</th><th>{{ __('Name') }}</th><th>{{ __('Designation') }}</th><th>{{ __('Line') }}</th><th>{{ __('Service months') }}</th><th>{{ __('Base') }}</th><th>%</th><th>{{ __('Amount') }}</th><th style="width:28mm">{{ __('Signature') }}</th></tr></thead>
    <tbody>@foreach($items as $k => $i)<tr><td>{{ bnf($k + 1) }}</td><td>{{ bnf($i->employee?->employee_code) }}</td><td>{{ $i->employee?->label }}</td><td>{{ $i->employee?->designation?->label }}</td><td>{{ $i->employee?->line?->name }}</td><td>{{ bnf($i->service_months) }}</td><td style="text-align:right">{{ bnf(number_format($i->base_amount)) }}</td><td>{{ bnf($i->percent + 0) }}</td><td style="text-align:right">{{ bnf(number_format($i->amount)) }}</td><td style="height:9mm"></td></tr>@endforeach</tbody>
    <tfoot><tr style="font-weight:bold"><td colspan="8">{{ __('Total') }}</td><td style="text-align:right">{{ bnf(number_format($items->sum('amount'))) }}</td><td></td></tr></tfoot>
</table>
