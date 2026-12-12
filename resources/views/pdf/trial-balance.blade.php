@include('pdf._style')
@include('pdf._letterhead')
<h2>{{ __('Trial Balance') }} — {{ __('As on :d', ['d' => fdate($to)]) }}</h2>
<table class="t">
    <thead><tr><th>{{ __('Code') }}</th><th>{{ __('Account') }}</th><th>{{ __('Type') }}</th><th class="r">{{ __('Debit') }}</th><th class="r">{{ __('Credit') }}</th></tr></thead>
    <tbody>@foreach($rows as $h)<tr><td>{{ $h->code }}</td><td>{{ $h->name }}</td><td>{{ label($h->type) }}</td><td class="r">{{ $h->dr ? money($h->dr) : '' }}</td><td class="r">{{ $h->cr ? money($h->cr) : '' }}</td></tr>@endforeach</tbody>
    <tfoot><tr><td colspan="3" class="r b">{{ __('Total') }}</td><td class="r b">{{ money($dr) }}</td><td class="r b">{{ money($cr) }}</td></tr></tfoot>
</table>
<p>{{ __('Income') }}: {{ money($income) }} · {{ __('Expense') }}: {{ money($expense) }} · {{ __('Net profit / (loss)') }}: {{ money($income - $expense) }}</p>
<table class="sig"><tr><td>{{ __('Prepared by') }}</td><td>{{ __('Checked by') }}</td><td>{{ __('Approved by') }}</td></tr></table>
