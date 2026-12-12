@include('pdf._style')
@include('pdf._letterhead')
<h2>নগদ বেতন প্রদান ও স্বাক্ষর শিট — {{ bnf(\Carbon\Carbon::parse($run->month)->locale('bn')->translatedFormat('F Y')) }}</h2>
<table class="t">
<thead><tr><th>ক্রম</th><th>আইডি</th><th>নাম</th><th>পদবি</th><th>লাইন</th><th>নিট প্রদেয়</th><th style="width:110px">স্বাক্ষর / টিপসই</th></tr></thead>
<tbody>@foreach($items as $k => $i)<tr style="height:26px"><td class="c">{{ bnf($k + 1) }}</td><td>{{ bnf($i->employee?->employee_code) }}</td><td>{{ $i->employee?->name_bn ?: $i->employee?->name }}</td><td>{{ $i->employee?->designation?->name_bn ?: $i->employee?->designation?->name }}</td><td>{{ $i->employee?->line?->name }}</td><td class="r">{{ bnf(n($i->net_pay)) }}</td><td></td></tr>@endforeach
<tr class="b"><td colspan="5" class="r">মোট ({{ bnf($items->count()) }} জন)</td><td class="r">{{ bnf(n($items->sum('net_pay'))) }}</td><td></td></tr></tbody></table>
<p>কথায়: {{ amount_in_words($items->sum('net_pay')) }}</p>
<table class="sig"><tr><td><span>প্রদানকারী</span></td><td><span>হিসাব বিভাগ</span></td><td><span>অনুমোদনকারী</span></td></tr></table>
