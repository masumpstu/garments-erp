<?php

namespace Tests\Feature;

use App\Models\AttendanceCorrection;
use App\Models\AttendanceDay;
use App\Models\AttendanceDevice;
use App\Models\Employee;
use App\Models\OtApproval;
use App\Models\User;
use App\Services\AttendanceService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceTest extends TestCase
{
    use RefreshDatabase;

    protected Employee $emp;

    protected Carbon $day;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpCompany();
        $this->emp = Employee::create([
            'company_id' => $this->company->id, 'employee_code' => '00001', 'punch_card_no' => '900001', 'name' => 'Rupa Akter',
            'gender' => 'female', 'dob' => '1999-01-01', 'joining_date' => '2025-01-01', 'status' => 'active',
        ]);
        // a Monday, not a weekly holiday
        $this->day = Carbon::parse('2026-11-09');
    }

    protected function push(array $punches)
    {
        $d = AttendanceDevice::create(['company_id' => $this->company->id, 'name' => 'Gate-1', 'api_token' => 'tok123', 'type' => 'in_out']);

        return $this->postJson('/api/attendance/push', ['punches' => $punches], ['X-Device-Token' => $d->api_token]);
    }

    public function test_device_push_requires_token(): void
    {
        $this->postJson('/api/attendance/push', ['punches' => []])->assertStatus(401);
    }

    public function test_ot_is_real_clock_time_and_flagged_not_capped(): void
    {
        $this->push([
            ['card_no' => '900001', 'time' => '2026-11-09 07:52:00'],
            ['card_no' => '900001', 'time' => '2026-11-09 21:35:00'], // 4 h 35 m after the 17:00 shift end
        ])->assertOk()->assertJson(['ok' => true, 'saved' => 2]);

        (new AttendanceService($this->company->id))->process($this->day);
        $a = AttendanceDay::where('employee_id', $this->emp->id)->firstOrFail();
        $this->assertSame('present', $a->status);
        $this->assertSame(275, $a->ot_minutes);           // full OT kept, nothing cut to the 2 h limit
        $this->assertTrue($a->ot_flag);
        $this->assertStringContainsString('daily>2', $a->ot_flag_reason);
        $this->assertStringContainsString('no pre-approval', $a->ot_flag_reason);
    }

    public function test_approved_ot_within_limit_is_not_flagged_and_late_is_detected(): void
    {
        OtApproval::create(['company_id' => $this->company->id, 'date' => '2026-11-09', 'employee_id' => $this->emp->id, 'max_hours' => 2, 'status' => 'approved']);
        $this->push([
            ['card_no' => '900001', 'time' => '2026-11-09 08:25:00'],
            ['card_no' => '900001', 'time' => '2026-11-09 18:30:00'],
        ])->assertOk();
        (new AttendanceService($this->company->id))->process($this->day);
        $a = AttendanceDay::where('employee_id', $this->emp->id)->firstOrFail();
        $this->assertSame('late', $a->status);
        $this->assertSame(25, $a->late_minutes);
        $this->assertSame(90, $a->ot_minutes);
        $this->assertFalse($a->ot_flag);
    }

    public function test_absent_and_weekend(): void
    {
        (new AttendanceService($this->company->id))->process('2026-11-09', '2026-11-13');
        $this->assertSame('absent', AttendanceDay::whereDate('date', '2026-11-09')->value('status'));
        $this->assertSame('weekend', AttendanceDay::whereDate('date', '2026-11-13')->value('status')); // Friday
    }

    public function test_manual_correction_needs_approval_by_someone_else(): void
    {
        $officer = User::create(['company_id' => $this->company->id, 'name' => 'HR Officer', 'email' => 'hr@test.test', 'password' => 'Secret@123',
            'role_id' => \App\Models\Role::where('slug', 'hr-officer')->value('id'), 'is_active' => true, 'password_changed_at' => now()]);
        (new AttendanceService($this->company->id))->process($this->day);
        $this->actingAs($officer)->post(route('attendance.corrections.store'), [
            'employee_id' => $this->emp->id, 'date' => '2026-11-09', 'new_in' => '07:55', 'new_out' => '17:05', 'reason' => 'Machine was down at the gate',
        ])->assertRedirect();
        $this->assertSame('absent', AttendanceDay::where('employee_id', $this->emp->id)->value('status')); // unchanged until approval
        $c = AttendanceCorrection::firstOrFail();
        $this->actingAs($officer)->post(route('attendance.corrections.decide', $c), ['status' => 'approved'])->assertForbidden(); // no approve permission
        $this->actingAs($this->admin)->post(route('attendance.corrections.decide', $c), ['status' => 'approved'])->assertRedirect();
        $a = AttendanceDay::where('employee_id', $this->emp->id)->firstOrFail();
        $this->assertSame('present', $a->status);
        $this->assertTrue($a->manual);
        // reprocessing keeps the approved correction
        (new AttendanceService($this->company->id))->process($this->day);
        $this->assertSame('present', $a->fresh()->status);
    }
}
