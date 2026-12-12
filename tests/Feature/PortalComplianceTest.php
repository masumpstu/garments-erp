<?php

namespace Tests\Feature;

use App\Models\ComplianceDocument;
use App\Models\Employee;
use App\Models\LeaveApplication;
use App\Models\LeaveType;
use App\Models\PayrollItem;
use App\Models\PayrollRun;
use App\Models\Role;
use App\Models\User;
use App\Models\WageGrade;
use App\Services\AlertService;
use App\Services\ComplianceService;
use App\Services\SalaryService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortalComplianceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpCompany();
        $this->actingAs($this->admin);
    }

    protected function worker(string $code, float $gross, string $grade = 'Grade-4'): Employee
    {
        $e = Employee::create(['company_id' => $this->company->id, 'employee_code' => $code, 'name' => 'Worker '.$code, 'gender' => 'female', 'dob' => '1998-01-01',
            'joining_date' => '2025-01-01', 'status' => 'active', 'employee_type' => 'worker', 'salary_type' => 'fixed',
            'wage_grade_id' => WageGrade::where('name', $grade)->value('id')]);
        SalaryService::assign($e, $gross, '2025-01-01');

        return $e;
    }

    protected function slip(Employee $e, string $status, float $net): PayrollItem
    {
        $run = PayrollRun::create(['company_id' => $this->company->id, 'month' => '2026-11-01', 'status' => $status]);

        return PayrollItem::create(['payroll_run_id' => $run->id, 'employee_id' => $e->id, 'gross' => 17000, 'gross_earning' => 17000, 'net_pay' => $net]);
    }

    public function test_worker_portal_shows_only_own_approved_payslips_and_takes_leave(): void
    {
        $me = $this->worker('00001', 17000);
        $other = $this->worker('00002', 17000);
        $mine = $this->slip($me, 'approved', 16890);
        $draft = $this->slip($me, 'draft', 11111);
        $theirs = $this->slip($other, 'approved', 16500);
        $user = User::create(['company_id' => $this->company->id, 'name' => 'W', 'username' => 'w1', 'email' => 'w1@test.test', 'password' => 'Worker@12345',
            'role_id' => Role::where('slug', 'worker')->value('id'), 'employee_id' => $me->id, 'is_active' => true, 'password_changed_at' => now()]);

        $this->actingAs($user);
        $this->get('/my')->assertOk()->assertSee($me->employee_code)->assertSee(money(16890), false)->assertDontSee(money(11111), false);
        $this->get("/my/payslip/{$mine->id}")->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get("/my/payslip/{$draft->id}")->assertNotFound();
        $this->get("/my/payslip/{$theirs->id}")->assertNotFound();
        $this->get('/employees')->assertForbidden();
        $this->get('/dashboard')->assertForbidden();
        $this->get('/')->assertRedirect(route('my.home'));

        $cl = LeaveType::where('code', 'CL')->first();
        $this->post('/my/leave', ['leave_type_id' => $cl->id, 'from_date' => '2026-12-20', 'to_date' => '2026-12-21', 'reason' => 'Family'])->assertRedirect(route('my.home'));
        $l = LeaveApplication::withoutGlobalScopes()->firstOrFail();
        $this->assertSame([$me->id, 'pending', 2.0], [$l->employee_id, $l->status, (float) $l->days]);
        // more than the 3-day limit for casual leave is refused
        $this->post('/my/leave', ['leave_type_id' => $cl->id, 'from_date' => '2026-12-24', 'to_date' => '2026-12-28'])->assertSessionHasErrors('leave_type_id');
    }

    public function test_audit_pack_checks_wages_age_and_documents(): void
    {
        $this->worker('00001', 17000);
        $low = $this->worker('00002', 16000);
        $this->worker('00003', 19500, 'Grade-3');
        ComplianceDocument::create(['company_id' => $this->company->id, 'title' => 'Fire licence', 'doc_no' => 'FL-1', 'expiry_date' => '2026-11-30']);

        $p = ComplianceService::pack(Carbon::parse('2026-12-01'));
        $this->assertSame([$low->id], $p['below']->pluck('employee.id')->all());
        $checks = collect($p['checks'])->mapWithKeys(fn ($c) => [$c[0] => $c[1]]);
        $this->assertTrue($checks['No worker under 18']);
        $this->assertFalse($checks['Every worker paid at least the grade minimum']);
        $this->assertFalse($checks['All licences and certificates valid']);
        $this->assertFalse($checks['Fire drill within the last 90 days']);

        // before the December 2026 grades the wage check cannot be made, and says so instead of passing
        $nov = collect(ComplianceService::pack(Carbon::parse('2026-11-01'))['checks'])->mapWithKeys(fn ($c) => [$c[0] => $c[1]]);
        $this->assertNull($nov['Every worker paid at least the grade minimum']);

        $this->get('/compliance?month=2026-12')->assertOk()->assertSee('Fire licence');
        $this->get('/compliance/audit-pack?month=2026-12')->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertSame('2027-01-09', ComplianceService::wageDueDate(Carbon::parse('2026-12-01'))->toDateString());
    }

    public function test_alerts_dashboard_and_reports_follow_permissions(): void
    {
        ComplianceDocument::create(['company_id' => $this->company->id, 'title' => 'Trade licence', 'expiry_date' => today()->addDays(5)]);
        $keys = AlertService::all()->pluck('key');
        $this->assertContains('docs_expiring', $keys);
        $this->assertContains('fire_drill', $keys);
        $this->artisan('erp:alerts', ['--no-sms' => true])->assertSuccessful();

        $this->actingAs($this->admin)->get('/dashboard')->assertOk()->assertSee('Trade licence', false);
        $this->get('/reports')->assertOk()->assertSee(route('accounts.trial-balance'), false);

        $hr = User::create(['company_id' => $this->company->id, 'name' => 'HR', 'username' => 'hr1', 'email' => 'hr1@test.test', 'password' => 'Hr@123456',
            'role_id' => Role::where('slug', 'hr-officer')->value('id'), 'is_active' => true, 'password_changed_at' => now()]);
        $this->actingAs($hr)->get('/reports')->assertOk()->assertSee(route('attendance.report', 'ot'), false)->assertDontSee(route('accounts.trial-balance'), false);
        $this->get('/dashboard')->assertOk()->assertDontSee(__('Cash and bank'));
        $this->get('/vouchers')->assertForbidden();
    }
}
