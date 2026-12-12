<?php

namespace Database\Seeders\Demo;

use App\Models\ComplianceDocument;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\Factory;
use App\Models\FireDrill;
use App\Models\Role;
use App\Models\Training;
use App\Models\User;

/**
 * One demo login for every role (password Demo@12345), each linked to a matching employee where one exists,
 * plus sample fire drills, trainings and licences so the compliance screens have something to show.
 * All of it is sample data: delete these users and records before going live.
 */
class UsersComplianceSeeder
{
    public const PASSWORD = 'Demo@12345';

    /** username => [role slug, display name, designation to link to (English name) or null] */
    public const USERS = [
        'companyadmin' => ['company-admin', 'Company Admin', null],
        'hrmanager' => ['hr-manager', 'HR Manager', null],
        'hrofficer' => ['hr-officer', 'HR Officer', 'HR Officer'],
        'payroll' => ['payroll-officer', 'Payroll Officer', null],
        'accounts' => ['accounts', 'Accounts Officer', 'Accounts Officer'],
        'merchandiser' => ['merchandiser', 'Merchandiser', 'Merchandiser'],
        'store' => ['store-keeper', 'Store Keeper', 'Store Keeper'],
        'production' => ['production-manager', 'Production Manager', 'Production Manager'],
        'supervisor' => ['line-supervisor', 'Line Supervisor', 'Line Supervisor'],
        'qc' => ['qc', 'QC Inspector', 'Quality Inspector'],
        'worker' => ['worker', 'Worker', 'Sewing Operator'],
    ];

    public function runFor(int $cid): void
    {
        $taken = [];
        foreach (static::USERS as $username => [$slug, $name, $designation]) {
            $emp = null;
            if ($designation) {
                $did = Designation::withoutGlobalScopes()->where('company_id', $cid)->where('name', $designation)->value('id');
                $emp = Employee::withoutGlobalScopes()->where('company_id', $cid)->where('designation_id', $did)->where('status', '!=', 'separated')->whereNotIn('id', $taken)->orderBy('id')->first();
                if ($emp) {
                    $taken[] = $emp->id;
                }
            }
            User::updateOrCreate(['username' => $username], [
                'company_id' => $cid, 'name' => $emp?->name ?? $name, 'email' => $username.'@demo.test', 'password' => static::PASSWORD,
                'role_id' => Role::where('slug', $slug)->value('id'), 'employee_id' => $emp?->id,
                'factory_id' => $slug === 'line-supervisor' ? $emp?->factory_id : null, 'unit_id' => $slug === 'line-supervisor' ? $emp?->unit_id : null,
                'is_active' => true, 'password_changed_at' => now(),
            ]);
        }

        $make = fn (string $cls, array $a) => $cls::withoutGlobalScopes()->create($a + ['company_id' => $cid]);
        $factory = Factory::withoutGlobalScopes()->where('company_id', $cid)->first();
        $workers = Employee::withoutGlobalScopes()->where('company_id', $cid)->where('status', '!=', 'separated')->count();
        foreach ([200, 115, 38] as $i => $ago) {
            $make(FireDrill::class, ['factory_id' => $factory?->id, 'date' => today()->subDays($ago), 'start_time' => '11:00', 'evacuation_minutes' => [4, 3, 3][$i],
                'participants' => $workers - [14, 9, 6][$i], 'conducted_by' => 'Fire Safety Committee',
                'observations' => ['Stair 2 slow; extra marshal added', 'All exits clear', 'Assembly point head count matched'][$i]]);
        }
        foreach ([
            [240, 'Fire safety and evacuation', 'Fire Service & Civil Defence', 'Fire, Electrical', 60, 3],
            [180, 'Workplace harassment and grievance', 'HR Department', 'Code of conduct, complaint box', 120, 2],
            [120, 'First aid basics', 'Red Crescent volunteer', 'First aid', 25, 4],
            [75, 'Chemical handling (finishing)', 'Compliance Officer', 'MSDS, PPE', 18, 2],
            [20, 'Participation Committee orientation', 'HR Department', 'Labour law, committee roles', 12, 2],
        ] as [$ago, $title, $trainer, $topic, $people, $hours]) {
            $make(Training::class, ['title' => $title, 'date' => today()->subDays($ago), 'trainer' => $trainer, 'topic' => $topic, 'participants' => $people, 'duration_hours' => $hours]);
        }
        foreach ([
            ['Trade Licence', 'DEMO-TL-001', 'City Corporation', -200, 165],
            ['Factory Licence', 'DEMO-FL-001', 'DIFE', -300, 430],
            ['Fire Licence', 'DEMO-FS-001', 'Fire Service & Civil Defence', -340, 20],
            ['Boiler Certificate', 'DEMO-BC-001', 'Chief Inspector of Boilers', -150, 210],
            ['Environmental Clearance', 'DEMO-EC-001', 'Department of Environment', -250, 115],
            ['BGMEA Membership', 'DEMO-BG-001', 'BGMEA', -100, 265],
            ['Building Structural Certificate', 'DEMO-SC-001', 'Structural engineer', -400, null],
        ] as [$title, $no, $by, $issued, $expires]) {
            $make(ComplianceDocument::class, ['factory_id' => $factory?->id, 'title' => $title, 'doc_no' => $no, 'issued_by' => $by,
                'issue_date' => today()->addDays($issued), 'expiry_date' => $expires === null ? null : today()->addDays($expires), 'alert_days' => 30]);
        }
    }
}
