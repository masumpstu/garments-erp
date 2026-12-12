<?php

namespace Database\Seeders\Demo;

use App\Models\Employee;
use App\Models\Holiday;
use App\Models\LeaveApplication;
use App\Models\LeaveType;
use App\Models\OtApproval;
use App\Services\AttendanceService;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\DB;

/**
 * Sample punches from the 1st of last month to yesterday, a few leaves,
 * holidays and OT pre-approvals, then runs the normal attendance processing.
 * Most sewing workers leave around 7 pm (about 2 h OT); a few stay later, so
 * the red flags can be seen. Times are random sample data.
 */
class AttendanceSeeder
{
    public function runFor(int $cid): void
    {
        mt_srand(77);
        $from = today()->subMonthNoOverflow()->startOfMonth();
        $to = today()->subDay();
        $year = today()->year;

        foreach ([
            ["$year-02-21", 'Shaheed Day & International Mother Language Day'], ["$year-03-26", 'Independence Day'],
            ["$year-04-14", 'Pohela Boishakh'], ["$year-05-01", 'May Day'], ["$year-08-15", 'National Mourning Day'],
            ["$year-12-16", 'Victory Day'], ["$year-12-25", 'Christmas Day'],
        ] as [$d, $n]) {
            Holiday::withoutGlobalScopes()->firstOrCreate(['company_id' => $cid, 'date' => $d], ['name' => $n, 'type' => 'festival']);
        }

        $emps = Employee::withoutGlobalScopes()->where('company_id', $cid)->get();
        $weekend = [5];
        $holidays = Holiday::withoutGlobalScopes()->where('company_id', $cid)->pluck('date')->map(fn ($d) => Carbon::parse($d)->toDateString())->flip();

        // a few approved casual / sick leaves
        $cl = LeaveType::withoutGlobalScopes()->where('company_id', $cid)->where('code', 'CL')->first();
        $sl = LeaveType::withoutGlobalScopes()->where('company_id', $cid)->where('code', 'SL')->first();
        $leaveDays = [];
        foreach ($emps->random(min(18, $emps->count())) as $e) {
            $start = $from->copy()->addDays(mt_rand(0, max(0, $from->diffInDays($to) - 3)));
            $len = mt_rand(1, 2);
            $type = mt_rand(0, 1) ? $cl : $sl;
            LeaveApplication::withoutGlobalScopes()->create([
                'company_id' => $cid, 'employee_id' => $e->id, 'leave_type_id' => $type->id, 'from_date' => $start->toDateString(),
                'to_date' => $start->copy()->addDays($len - 1)->toDateString(), 'days' => $len, 'reason' => $type->code === 'SL' ? 'Fever' : 'Family work',
                'status' => 'approved', 'approved_at' => now(),
            ]);
            for ($i = 0; $i < $len; $i++) {
                $leaveDays[$e->id.'|'.$start->copy()->addDays($i)->toDateString()] = true;
            }
        }

        // OT pre-approval (2 h) for every sewing line and for cutting/finishing on working days; Friday duty has none, so it is flagged
        $lines = DB::table('lines')->where('company_id', $cid)->pluck('id');
        $depts = DB::table('departments')->where('company_id', $cid)->whereIn('code', ['CUT', 'FIN'])->pluck('id');
        $punches = [];
        $now = now();
        foreach (CarbonPeriod::create($from, $to) as $day) {
            $date = $day->toDateString();
            $off = in_array($day->dayOfWeek, $weekend, true) || isset($holidays[$date]);
            if (! $off) {
                foreach ($lines as $l) {
                    OtApproval::withoutGlobalScopes()->create(['company_id' => $cid, 'date' => $date, 'line_id' => $l, 'max_hours' => 2, 'reason' => 'Shipment pressure', 'status' => 'approved']);
                }
                foreach ($depts as $dp) {
                    OtApproval::withoutGlobalScopes()->create(['company_id' => $cid, 'date' => $date, 'department_id' => $dp, 'max_hours' => 2, 'reason' => 'Cutting / finishing for shipment', 'status' => 'approved']);
                }
            }
            foreach ($emps as $e) {
                if ($e->joining_date->gt($day) || isset($leaveDays[$e->id.'|'.$date])) {
                    continue;
                }
                $isLine = (bool) $e->line_id;
                if ($off) {
                    // some line workers come on a few Fridays (weekly holiday duty)
                    if (! $isLine || $day->dayOfWeek !== 5 || mt_rand(1, 100) > 12) {
                        continue;
                    }
                    $in = $day->copy()->setTime(8, mt_rand(0, 9), mt_rand(0, 59));
                    $out = $day->copy()->setTime(13, mt_rand(0, 30), mt_rand(0, 59));
                } else {
                    if (mt_rand(1, 100) <= 4) {
                        continue; // absent
                    }
                    $late = mt_rand(1, 100) <= 7;
                    $in = $day->copy()->setTime($late ? 8 : 7, $late ? mt_rand(12, 45) : mt_rand(40, 59), mt_rand(0, 59));
                    if ($e->employee_type === 'staff') {
                        $out = $day->copy()->setTime(17, mt_rand(5, 59), mt_rand(0, 59));
                    } else {
                        $r = mt_rand(1, 100);
                        // 17:00 shift end; most work about 2 h OT, a few go longer (these get red flags)
                        $out = match (true) {
                            $r <= 15 => $day->copy()->setTime(17, mt_rand(0, 15)),
                            $r <= 92 => $day->copy()->setTime(18, mt_rand(40, 59)),
                            $r <= 98 => $day->copy()->setTime(20, mt_rand(0, 30)),
                            default => $day->copy()->setTime(22, mt_rand(0, 40)),
                        };
                        $out->second(mt_rand(0, 59));
                    }
                }
                foreach ([$in, $out] as $t) {
                    $punches[] = ['company_id' => $cid, 'employee_id' => $e->id, 'card_no' => $e->punch_card_no, 'punch_time' => $t->toDateTimeString(),
                        'device_id' => null, 'source' => 'import', 'direction' => null, 'processed' => false, 'created_at' => $now, 'updated_at' => $now];
                }
            }
        }
        foreach (array_chunk($punches, 1000) as $chunk) {
            DB::table('raw_punches')->insertOrIgnore($chunk);
        }
        (new AttendanceService($cid))->process($from, $to);
    }
}
