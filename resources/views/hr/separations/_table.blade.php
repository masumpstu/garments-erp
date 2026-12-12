<table class="tbl">
    <tbody>
    @foreach($c['lines'] as $l)
        @if($l['amount'] > 0 || $l['type'] === 'earning')
        <tr><td>{{ __($l['label']) }}</td><td class="text-right {{ $l['type'] === 'deduction' ? 'text-red-600' : '' }}">{{ $l['type'] === 'deduction' ? '−' : '' }}{{ money($l['amount']) }}</td></tr>
        @endif
    @endforeach
    <tr class="font-semibold"><td>{{ __('Net payable') }}</td><td class="text-right text-lg">{{ money($c['net']) }}</td></tr>
    </tbody>
</table>
<p class="p-3 text-xs text-muted">{{ __('Gross') }} {{ money($c['gross']) }} · {{ __('Basic') }} {{ money($c['basic']) }} · {{ __('Service') }} {{ n($c['service']['years']) }} {{ __('years') }} {{ n($c['service']['months']) }} {{ __('months') }} ({{ __('counted as') }} {{ n($c['service']['counted_years']) }}) · {{ __('Rules from Settings > HR & final settlement') }}</p>
