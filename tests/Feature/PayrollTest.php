<?php

namespace Tests\Feature;

use App\Models\AttendanceDay;
use App\Models\Employee;
use App\Models\Operation;
use App\Models\PayrollItem;
use App\Models\PayrollRun;
use App\Models\PieceWork;
use App\Services\SalaryService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PayrollTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpCompany();
    }

    protected function worker(string $code, string $type = 'fixed', float $gross = 20000, float $basic = 12000): Employee
    {
        $e = Employee::create([
            'company_id' => $this->company->id, 'employee_code' => $code, 'name' => 'Worker '.$code, 'gender' => 'female',
            'dob' => '1998-01-01', 'joining_date' => '2025-01-01', 'status' => 'active', 'employee_type' => 'worker', 'salary_type' => $type,
        ]);
        $hr = $gross - $basic - 750 - 450 - 1250;
        SalaryService::assign($e, $gross, '2025-01-01', 'custom', null, ['gross' => $gross, 'basic' => $basic, 'house_rent' => $hr, 'medical' => 750, 'conveyance' => 450, 'food' => 1250]);

        return $e;
    }

    /** Full November 2026: Fridays weekend, other days present; OT minutes on the first $otDays working days. */
    protected function fullMonth(Employee $e, int $otDays = 0, int $otMinutes = 0): void
    {
        $d = Carbon::parse('2026-11-01');
        $n = 0;
        while ($d->month === 11) {
            $isFri = $d->isFriday();
            AttendanceDay::create([
                'company_id' => $this->company->id, 'employee_id' => $e->id, 'date' => $d->toDateString(),
                'status' => $isFri ? 'weekend' : 'present', 'in_time' => $isFri ? null : $d->copy()->setTime(7, 55), 'out_time' => $isFri ? null : $d->copy()->setTime(17, 0),
                'worked_minutes' => $isFri ? 0 : 480, 'ot_minutes' => (! $isFri && $n < $otDays) ? $otMinutes : 0,
            ]);
            if (! $isFri) {
                $n++;
            }
            $d->addDay();
        }
    }

    public function test_ot_amount_is_basic_over_208_times_2_times_real_hours(): void
    {
        $e = $this->worker('00001');
        $this->fullMonth($e, 10, 150); // 10 days × 2 h 30 m = 25 OT hours, nothing capped

        $this->actingAs($this->admin)->post('/payroll', ['month' => '2026-11'])->assertRedirect();
        $item = PayrollItem::where('employee_id', $e->id)->firstOrFail();

        $this->assertEqualsWithDelta(25.0, (float) $item->ot_hours, 0.001);
        $this->assertEqualsWithDelta(12000 / 208 * 2, (float) $item->ot_rate, 0.01);
        $this->assertEqualsWithDelta(round(12000 / 208 * 2 * 25, 2), (float) $item->ot_amount, 0.05);
        $this->assertEquals(0, (float) $item->absent_days);
        $this->assertGreaterThan(0, (float) $item->attendance_bonus); // full month, no absence
        $this->assertEqualsWithDelta(20000 + (float) $item->ot_amount + (float) $item->attendance_bonus, (float) $item->gross_earning, 1);

        // workflow: draft → review → approve → lock; locked cannot go back
        $run = PayrollRun::firstOrFail();
        $this->post("/payroll/{$run->id}/to/review")->assertRedirect();
        $this->post("/payroll/{$run->id}/to/approved")->assertRedirect();
        $this->post("/payroll/{$run->id}/to/locked")->assertRedirect();
        $this->assertSame('locked', $run->fresh()->status);
        $this->post("/payroll/{$run->id}/to/draft");
        $this->assertSame('locked', $run->fresh()->status);

        $this->get("/payroll/{$run->id}/payslips")->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get("/payroll/{$run->id}/sheet")->assertOk();
        $this->get("/payroll/{$run->id}/advice/bank")->assertOk();
    }

    public function test_absent_day_is_deducted_from_basic(): void
    {
        $e = $this->worker('00002');
        $this->fullMonth($e);
        AttendanceDay::where('employee_id', $e->id)->whereDate('date', '2026-11-10')->update(['status' => 'absent', 'in_time' => null, 'out_time' => null, 'worked_minutes' => 0]);

        $this->actingAs($this->admin)->post('/payroll', ['month' => '2026-11']);
        $item = PayrollItem::where('employee_id', $e->id)->firstOrFail();
        $this->assertEquals(1, (float) $item->absent_days);
        $this->assertEqualsWithDelta(12000 / 30, (float) $item->absent_deduction, 0.01);
        $this->assertEquals(0, (float) $item->attendance_bonus);
    }

    public function test_piece_rate_is_topped_up_to_minimum_wage(): void
    {
        $low = $this->worker('00003', 'piece', 17000, 9400);
        $high = $this->worker('00004', 'piece', 17000, 9400);
        $this->fullMonth($low);
        $this->fullMonth($high);
        $op = Operation::create(['company_id' => $this->company->id, 'name' => 'Side seam', 'smv' => 0.5, 'rate' => 0.5]);
        PieceWork::create(['company_id' => $this->company->id, 'employee_id' => $low->id, 'date' => '2026-11-12', 'operation_id' => $op->id, 'qty' => 10000, 'rate' => 0.5, 'amount' => 5000]);
        PieceWork::create(['company_id' => $this->company->id, 'employee_id' => $high->id, 'date' => '2026-11-12', 'operation_id' => $op->id, 'qty' => 40000, 'rate' => 0.5, 'amount' => 20000]);

        $this->actingAs($this->admin)->post('/payroll', ['month' => '2026-11']);
        $a = PayrollItem::where('employee_id', $low->id)->firstOrFail();
        $b = PayrollItem::where('employee_id', $high->id)->firstOrFail();

        $this->assertEqualsWithDelta(5000, (float) $a->piece_earning, 0.01);
        $this->assertEqualsWithDelta(12000, (float) $a->topup, 0.01);   // 17,000 minimum − 5,000 earned
        $this->assertEqualsWithDelta(20000, (float) $b->piece_earning, 0.01);
        $this->assertEquals(0, (float) $b->topup);                      // above minimum, no top-up
    }

    public function test_wage_grade_version_keeps_old_months(): void
    {
        $g = \App\Models\WageGrade::where('name', 'Grade-4')->firstOrFail();
        $this->actingAs($this->admin)->post("/wage-grades/{$g->id}/versions", ['effective_from' => '2027-12-01', 'gross' => 18500])->assertRedirect();
        $this->assertEquals(17000, (float) $g->versionOn('2027-06-15')->gross);
        $this->assertEquals(18500, (float) $g->versionOn('2027-12-15')->gross);
    }

    public function test_festival_bonus_and_increment(): void
    {
        $e = $this->worker('00005');                       // joined 2025-01-01, basic 12,000
        $new = Employee::create(['company_id' => $this->company->id, 'employee_code' => '00006', 'name' => 'New', 'gender' => 'male', 'dob' => '2000-01-01', 'joining_date' => '2026-10-01', 'status' => 'probation']);
        SalaryService::assign($new, 17000, '2026-10-01');

        $this->actingAs($this->admin)->post('/festival-bonus', ['title' => 'Eid', 'festival_date' => '2027-03-20', 'basis' => 'basic', 'percent' => 100, 'min_service_months' => 12])->assertRedirect();
        $run = \App\Models\BonusRun::firstOrFail();
        $this->assertSame(1, $run->items()->count());       // the new joiner is below 12 months
        $this->assertEquals(12000, (float) $run->items()->first()->amount);
        $this->get("/festival-bonus/{$run->id}")->assertOk();
        $this->get("/festival-bonus/{$run->id}?format=pdf")->assertOk();

        $this->post('/increments', ['effective_from' => '2027-01', 'percent' => 5, 'min_service_months' => 12, 'applies_to' => 'worker'])->assertRedirect();
        $inc = \App\Models\IncrementRun::firstOrFail();
        $this->assertSame(1, $inc->items()->count());
        $this->post("/increments/{$inc->id}/approve")->assertRedirect();
        $this->assertEquals(12600, (float) $e->salaryOn('2027-01-15')->basic);
        $this->assertEquals(12000, (float) $e->salaryOn('2026-12-15')->basic); // earlier months unchanged
    }
}
