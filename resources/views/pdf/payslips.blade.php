@include('pdf._style')
<style>
 .slip{border:0.8px solid #888;padding:6px 8px;margin-bottom:8px;page-break-inside:avoid}
 .slip table{width:100%;border-collapse:collapse;font-size:8.6pt}
 .slip td{padding:1px 3px;vertical-align:top}
 .slip .k{color:#555}
 .slip .hd2{text-align:center;font-weight:bold;font-size:10.5pt}
 .slip .tot td{border-top:0.6px solid #888;font-weight:bold}
</style>
@php $co = company(); $mn = bnf(\Carbon\Carbon::parse($run->month)->locale('bn')->translatedFormat('F Y')); @endphp
@foreach($items as $idx => $i)
@php $e = $i->employee; @endphp
<div class="slip">
    <div class="hd2">{{ $co?->name_bn ?: $co?->name }}</div>
    <div class="c" style="font-size:9pt">বেতন স্লিপ — {{ $mn }}</div>
    <table>
        <tr><td class="k">নাম:</td><td class="b">{{ $e?->name_bn ?: $e?->name }}</td><td class="k">আইডি:</td><td>{{ bnf($e?->employee_code) }}</td><td class="k">পদবি:</td><td>{{ $e?->designation?->name_bn ?: $e?->designation?->name }}</td></tr>
        <tr><td class="k">লাইন/বিভাগ:</td><td>{{ $e?->line?->name ?? ($e?->department?->name_bn ?: $e?->department?->name) }}</td><td class="k">যোগদান:</td><td>{{ bnf($e?->joining_date?->format('d/m/Y')) }}</td><td class="k">গ্রেড বেতন:</td><td>{{ bnf(n($i->gross)) }}</td></tr>
    </table>
    <table style="margin-top:3px">
        <tr>
            <td style="width:34%;border-right:0.5px solid #bbb">
                <table>
                    <tr><td class="k">মাসের দিন</td><td class="r">{{ bnf($i->month_days) }}</td></tr>
                    <tr><td class="k">উপস্থিত</td><td class="r">{{ bnf(n($i->present_days)) }}</td></tr>
                    <tr><td class="k">অনুপস্থিত</td><td class="r">{{ bnf(n($i->absent_days)) }}</td></tr>
                    <tr><td class="k">ছুটি</td><td class="r">{{ bnf(n($i->leave_days)) }}</td></tr>
                    <tr><td class="k">সাপ্তাহিক/উৎসব ছুটি</td><td class="r">{{ bnf(n($i->weekend_days + $i->holiday_days)) }}</td></tr>
                    <tr><td class="k">দেরি (দিন)</td><td class="r">{{ bnf($i->late_days) }}</td></tr>
                    <tr><td class="k">ওভারটাইম (ঘণ্টা)</td><td class="r">{{ bnf(n($i->ot_hours, 2)) }}</td></tr>
                    <tr><td class="k">ওটি রেট</td><td class="r">{{ bnf(n($i->ot_rate, 2)) }}</td></tr>
                </table>
            </td>
            <td style="width:33%;border-right:0.5px solid #bbb">
                <table>
                    @if(($i->breakdown['salary_type'] ?? 'fixed') === 'piece')
                        <tr><td class="k">পিস রেট আয়</td><td class="r">{{ bnf(n($i->piece_earning, 2)) }}</td></tr>
                        <tr><td class="k">ন্যূনতম মজুরি পূরণ</td><td class="r">{{ bnf(n($i->topup, 2)) }}</td></tr>
                    @else
                        <tr><td class="k">মূল বেতন</td><td class="r">{{ bnf(n($i->breakdown['earned']['basic'] ?? $i->basic, 2)) }}</td></tr>
                        <tr><td class="k">বাড়ি ভাড়া</td><td class="r">{{ bnf(n($i->breakdown['earned']['house_rent'] ?? $i->house_rent, 2)) }}</td></tr>
                        <tr><td class="k">চিকিৎসা</td><td class="r">{{ bnf(n($i->breakdown['earned']['medical'] ?? $i->medical, 2)) }}</td></tr>
                        <tr><td class="k">যাতায়াত</td><td class="r">{{ bnf(n($i->breakdown['earned']['conveyance'] ?? $i->conveyance, 2)) }}</td></tr>
                        <tr><td class="k">খাদ্য</td><td class="r">{{ bnf(n($i->breakdown['earned']['food'] ?? $i->food, 2)) }}</td></tr>
                    @endif
                    <tr><td class="k">ওভারটাইম</td><td class="r">{{ bnf(n($i->ot_amount, 2)) }}</td></tr>
                    <tr><td class="k">হাজিরা বোনাস</td><td class="r">{{ bnf(n($i->attendance_bonus, 2)) }}</td></tr>
                    @if($i->night_allowance + $i->tiffin + $i->holiday_pay > 0)<tr><td class="k">নাইট/টিফিন/ছুটির দিনের ভাতা</td><td class="r">{{ bnf(n($i->night_allowance + $i->tiffin + $i->holiday_pay, 2)) }}</td></tr>@endif
                    @if($i->incentive + $i->other_earning > 0)<tr><td class="k">প্রণোদনা/অন্যান্য</td><td class="r">{{ bnf(n($i->incentive + $i->other_earning, 2)) }}</td></tr>@endif
                    <tr class="tot"><td>মোট আয়</td><td class="r">{{ bnf(n($i->gross_earning, 2)) }}</td></tr>
                </table>
            </td>
            <td style="width:33%">
                <table>
                    <tr><td class="k">অনুপস্থিতি কর্তন</td><td class="r">{{ bnf(n($i->absent_deduction, 2)) }}</td></tr>
                    <tr><td class="k">অগ্রিম/ঋণ</td><td class="r">{{ bnf(n($i->advance_deduction, 2)) }}</td></tr>
                    <tr><td class="k">স্ট্যাম্প</td><td class="r">{{ bnf(n($i->stamp, 2)) }}</td></tr>
                    @if($i->tax > 0)<tr><td class="k">আয়কর</td><td class="r">{{ bnf(n($i->tax, 2)) }}</td></tr>@endif
                    @if($i->other_deduction > 0)<tr><td class="k">অন্যান্য কর্তন</td><td class="r">{{ bnf(n($i->other_deduction, 2)) }}</td></tr>@endif
                    <tr class="tot"><td>মোট কর্তন</td><td class="r">{{ bnf(n($i->total_deduction, 2)) }}</td></tr>
                    <tr class="tot"><td style="font-size:10pt">নিট প্রদেয়</td><td class="r" style="font-size:10pt">{{ bnf(n($i->net_pay)) }}</td></tr>
                    <tr><td colspan="2" class="k" style="font-size:7.5pt">কথায়: {{ amount_in_words($i->net_pay) }}</td></tr>
                </table>
            </td>
        </tr>
    </table>
    <table style="margin-top:14px"><tr><td>প্রাপকের স্বাক্ষর ..................</td><td class="r">কর্তৃপক্ষের স্বাক্ষর ..................</td></tr></table>
</div>
@endforeach
