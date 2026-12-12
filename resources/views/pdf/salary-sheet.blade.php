@include('pdf._style')
<style> table.t{font-size:7.4pt} table.t th{font-size:7pt} .sub td{background:#f7f5ef;font-weight:bold} </style>
@include('pdf._letterhead')
<h2>বেতন ও ওভারটাইম শিট — {{ bnf(\Carbon\Carbon::parse($run->month)->locale('bn')->translatedFormat('F Y')) }}</h2>
@php $cols = ['gross','payable_days','absent_days','ot_hours','ot_amount','attendance_bonus','extra','piece','gross_earning','absent_deduction','advance_deduction','stamp','other_ded','total_deduction','net_pay']; $grand = array_fill_keys($cols, 0); $sl = 0; @endphp
<table class="t">
<thead><tr><th>ক্রম</th><th>আইডি</th><th>নাম</th><th>পদবি</th><th>গ্রেড বেতন</th><th>প্রদেয় দিন</th><th>অনুপ.</th><th>ওটি ঘণ্টা</th><th>ওটি টাকা</th><th>হাজিরা বোনাস</th><th>অন্যান্য ভাতা</th><th>পিস/টপ-আপ</th><th>মোট আয়</th><th>অনুপ. কর্তন</th><th>অগ্রিম</th><th>স্ট্যাম্প</th><th>কর/অন্যান্য</th><th>মোট কর্তন</th><th>নিট প্রদেয়</th><th style="width:60px">স্বাক্ষর</th></tr></thead>
<tbody>
@foreach($groups as $g => $list)
    @php $sum = array_fill_keys($cols, 0); @endphp
    <tr class="sub"><td colspan="20">{{ $g }}</td></tr>
    @foreach($list as $i)
        @php $sl++; $v = ['gross' => $i->gross, 'payable_days' => $i->payable_days, 'absent_days' => $i->absent_days, 'ot_hours' => $i->ot_hours, 'ot_amount' => $i->ot_amount, 'attendance_bonus' => $i->attendance_bonus,
            'extra' => $i->night_allowance + $i->tiffin + $i->holiday_pay + $i->incentive + $i->other_earning, 'piece' => $i->piece_earning + $i->topup, 'gross_earning' => $i->gross_earning,
            'absent_deduction' => $i->absent_deduction, 'advance_deduction' => $i->advance_deduction, 'stamp' => $i->stamp, 'other_ded' => $i->tax + $i->other_deduction, 'total_deduction' => $i->total_deduction, 'net_pay' => $i->net_pay];
            foreach ($cols as $c) { $sum[$c] += $v[$c]; $grand[$c] += $v[$c]; } @endphp
        <tr><td class="c">{{ bnf($sl) }}</td><td>{{ bnf($i->employee?->employee_code) }}</td><td>{{ $i->employee?->name_bn ?: $i->employee?->name }}</td><td>{{ $i->employee?->designation?->name_bn ?: $i->employee?->designation?->name }}</td>
            @foreach($cols as $c)<td class="r">{{ bnf(n($v[$c], in_array($c, ['ot_hours']) ? 2 : 0)) }}</td>@endforeach<td></td></tr>
    @endforeach
    <tr class="sub"><td colspan="4" class="r">উপমোট ({{ bnf($list->count()) }} জন)</td>@foreach($cols as $c)<td class="r">{{ bnf(n($sum[$c], $c === 'ot_hours' ? 2 : 0)) }}</td>@endforeach<td></td></tr>
@endforeach
<tr class="sub"><td colspan="4" class="r">সর্বমোট ({{ bnf($sl) }} জন)</td>@foreach($cols as $c)<td class="r">{{ bnf(n($grand[$c], $c === 'ot_hours' ? 2 : 0)) }}</td>@endforeach<td></td></tr>
</tbody></table>
<table class="sig"><tr><td><span>প্রস্তুতকারী</span></td><td><span>এইচআর ও প্রশাসন</span></td><td><span>হিসাব বিভাগ</span></td><td><span>অনুমোদনকারী</span></td></tr></table>
