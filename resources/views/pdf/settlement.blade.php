@include('pdf._style')
@include('pdf._letterhead')
<h2>চূড়ান্ত নিষ্পত্তি বিবরণী</h2>
<table class="t" style="margin-bottom:8px">
<tr><td>নাম: <b>{{ $e->name_bn ?: $e->name }}</b></td><td>আইডি: {{ bnf($e->employee_code) }}</td><td>পদবি: {{ $e->designation?->name_bn ?: $e->designation?->name }}</td></tr>
<tr><td>বিভাগ: {{ $e->department?->name_bn ?: $e->department?->name }}</td><td>যোগদান: {{ bnf($e->joining_date->format('d/m/Y')) }}</td><td>শেষ কর্মদিবস: {{ bnf($s->last_working_date->format('d/m/Y')) }}</td></tr>
<tr><td>ধরন: {{ ['resignation'=>'ইস্তফা','termination'=>'অবসান (টার্মিনেশন)','discharge'=>'ডিসচার্জ','dismissal'=>'বরখাস্ত','retirement'=>'অবসর','death'=>'মৃত্যু'][$s->type] ?? $s->type }}</td>
<td>চাকরিকাল: {{ bnf($c['service']['years']) }} বছর {{ bnf($c['service']['months']) }} মাস</td><td>মোট বেতন: {{ bnf(lakh_format($c['gross'], 2)) }}; মূল: {{ bnf(lakh_format($c['basic'], 2)) }}</td></tr>
</table>
@php $bn = ['Unpaid salary'=>'অপরিশোধিত বেতন','Earned leave due'=>'অর্জিত ছুটির পাওনা','Service benefit'=>'সার্ভিস বেনিফিট','Notice pay'=>'নোটিশ পে','Notice shortfall deduction'=>'নোটিশ ঘাটতি কর্তন','Outstanding advance / loan'=>'অগ্রিম/ঋণ বাকি']; @endphp
<table class="t">
<tr><th>বিবরণ</th><th class="r">টাকা</th></tr>
@foreach($c['lines'] as $l)
    @php $lbl = $l['label']; foreach($bn as $en => $b) { if (str_starts_with($lbl, $en)) { $lbl = $b.substr($lbl, strlen($en)); break; } } @endphp
    <tr><td>{{ bnf(str_replace(['days','years basic'], ['দিন','বছর মূল বেতন'], $lbl)) }}</td><td class="r">{{ $l['type']==='deduction' ? '(−) ' : '' }}{{ bnf(lakh_format($l['amount'], 2)) }}</td></tr>
@endforeach
<tr><td class="b">নিট প্রদেয়</td><td class="r b">{{ bnf(lakh_format($c['net'], 2)) }}</td></tr>
</table>
<p style="font-size:9pt">কথায়: {{ amount_in_words($c['net']) }} Taka only</p>
<table class="sig"><tr><td><span>প্রস্তুতকারী</span></td><td><span>হিসাব বিভাগ</span></td><td><span>অনুমোদনকারী</span></td></tr></table>
<p style="margin-top:30px">আমি উপরোক্ত পাওনা বুঝিয়া পাইলাম এবং প্রতিষ্ঠানের নিকট আমার আর কোনো দাবি নাই।</p>
<table class="sig"><tr><td></td><td></td><td><span>গ্রহীতার স্বাক্ষর</span></td></tr></table>
