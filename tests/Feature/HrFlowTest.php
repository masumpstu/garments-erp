<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\HrAction;
use App\Models\LeaveApplication;
use App\Models\LeaveType;
use App\Models\Separation;
use App\Models\WageGrade;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HrFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpCompany();
        $this->actingAs($this->admin);
    }

    protected function payload(array $over = []): array
    {
        return $over + [
            'employee_code' => '00001', 'name' => 'Rokeya Akter', 'name_bn' => 'রোকেয়া আক্তার', 'gender' => 'female',
            'dob' => '2000-01-15', 'joining_date' => '2024-01-01', 'employee_type' => 'worker', 'salary_type' => 'fixed',
            'status' => 'active', 'payment_method' => 'cash', 'wage_grade_id' => WageGrade::where('name', 'Grade-3')->value('id'),
            'gross' => 19200, 'salary_effective' => '2024-01-01',
        ];
    }

    public function test_joining_under_minimum_age_is_blocked(): void
    {
        $this->post(route('employees.store'), $this->payload(['dob' => '2008-06-01', 'joining_date' => '2026-01-01']))
            ->assertSessionHasErrors('dob');
        $this->assertSame(0, Employee::count());
    }

    public function test_employee_create_show_and_letters(): void
    {
        $this->post(route('employees.store'), $this->payload())->assertRedirect();
        $e = Employee::firstOrFail();
        $this->assertEquals(19200, (float) $e->currentSalary()->gross);
        $this->get(route('employees.show', $e))->assertOk()->assertSee('Rokeya');

        $this->post(route('hr-actions.store'), ['employee_id' => $e->id, 'type' => 'increment', 'effective_date' => '2025-01-01', 'increase' => 500])->assertRedirect();
        $a = HrAction::firstOrFail();
        $this->post(route('hr-actions.approve', $a))->assertRedirect();
        $this->assertSame('approved', $a->fresh()->status);
        $this->assertGreaterThan(19200, (float) $e->fresh()->currentSalary()->gross);
        $res = $this->get(route('hr-actions.letter', $a));
        $res->assertOk();
        $this->assertStringContainsString('application/pdf', $res->headers->get('content-type'));
    }

    public function test_leave_apply_and_approve(): void
    {
        $this->post(route('employees.store'), $this->payload())->assertRedirect();
        $e = Employee::firstOrFail();
        $cl = LeaveType::where('code', 'CL')->firstOrFail();
        $this->post(route('leaves.store'), ['employee_id' => $e->id, 'leave_type_id' => $cl->id, 'from_date' => now()->subDays(5)->toDateString(), 'to_date' => now()->subDays(4)->toDateString()])
            ->assertSessionHasNoErrors();
        $l = LeaveApplication::firstOrFail();
        $this->post(route('leaves.decide', $l), ['status' => 'approved'])->assertRedirect();
        $this->assertSame('approved', $l->fresh()->status);
        // more than the per-application limit is refused
        $this->post(route('leaves.store'), ['employee_id' => $e->id, 'leave_type_id' => $cl->id, 'from_date' => now()->addDays(1)->toDateString(), 'to_date' => now()->addDays(6)->toDateString()])
            ->assertSessionHasErrors();
    }

    public function test_final_settlement_resignation(): void
    {
        // 6 years 4 months of service at a gross of 19,200 → 6 counted years
        $this->post(route('employees.store'), $this->payload(['joining_date' => '2020-08-01', 'salary_effective' => '2020-08-01']))->assertRedirect();
        $e = Employee::firstOrFail();
        $this->post(route('separations.store'), ['employee_id' => $e->id, 'type' => 'resignation', 'notice_date' => '2026-11-01', 'last_working_date' => '2026-12-01', 'notice_given_days' => 60])
            ->assertRedirect();
        $s = Separation::firstOrFail();
        $c = $s->settlement;
        $basic = (float) $e->currentSalary()->basic;
        $this->assertSame(6, $c['service']['counted_years']);
        // labour law: resignation after 5–10 years → 14 days' basic per completed year
        $sb = collect($c['lines'])->firstWhere('key', 'service_benefit');
        $this->assertNotNull($sb);
        $this->assertEqualsWithDelta(round(14 * 6 * $basic / 30, 2), $sb['amount'], 1.0);
        $this->get(route('separations.pdf', $s))->assertOk();
        $this->post(route('separations.approve', $s))->assertRedirect();
        $this->assertSame('separated', $e->fresh()->status);
    }
}
