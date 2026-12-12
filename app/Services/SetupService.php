<?php

namespace App\Services;

use App\Models\AccountHead;
use App\Models\Company;
use App\Models\DefectType;
use App\Models\LeaveType;
use App\Models\Role;
use App\Models\Shift;
use App\Models\TnaTemplate;
use App\Models\WageGrade;
use App\Models\WageGradeVersion;

/**
 * Base data every new installation / company needs.
 */
class SetupService
{
    public static function seedRoles(): void
    {
        foreach (config('erp.roles') as $slug => [$name, $patterns]) {
            $role = Role::firstOrCreate(['slug' => $slug], ['name' => $name, 'is_system' => true]);
            // everyone with a login who is also on the payroll can see their own payslips and attendance
            if (! \DB::table('role_permissions')->where('role_id', $role->id)->exists()) {
                \DB::table('role_permissions')->insert(array_map(fn ($p) => ['role_id' => $role->id, 'permission' => $p], Role::expand(array_unique(array_merge($patterns, ['self_service.view'])))));
            }
        }
    }

    public static function seedCompany(Company $c): void
    {
        $cid = $c->id;
        $make = function (string $cls, array $rows) use ($cid) {
            foreach ($rows as $r) {
                $cls::withoutGlobalScopes()->firstOrCreate(['company_id' => $cid] + array_slice($r, 0, 1, true), $r + ['company_id' => $cid]);
            }
        };

        \App\Models\TnaTemplate::withoutGlobalScopes()->firstOrCreate(['company_id' => $cid, 'name' => 'Standard knit/woven order (90 days)'], ['tasks' => \App\Services\MerchandisingService::defaultTemplateTasks()]);

        // Leave rules — defaults per Bangladesh Labour Act 2006 (all editable in Leave Types)
        $make(LeaveType::class, [
            ['code' => 'CL', 'name' => 'Casual Leave', 'name_bn' => 'নৈমিত্তিক ছুটি', 'days_per_year' => 10, 'is_paid' => true, 'max_per_application' => 3],
            ['code' => 'SL', 'name' => 'Sick Leave', 'name_bn' => 'অসুস্থতাজনিত ছুটি', 'days_per_year' => 14, 'is_paid' => true],
            ['code' => 'EL', 'name' => 'Earned Leave', 'name_bn' => 'অর্জিত ছুটি', 'days_per_year' => 0, 'is_paid' => true, 'is_earned' => true, 'earn_per_days' => 18, 'max_accumulate' => 40, 'encashable' => true, 'min_service_days' => 365],
            ['code' => 'ML', 'name' => 'Maternity Leave', 'name_bn' => 'মাতৃত্বকালীন ছুটি', 'days_per_year' => 112, 'is_paid' => true, 'gender' => 'female', 'min_service_days' => 180],
            ['code' => 'FL', 'name' => 'Festival Leave', 'name_bn' => 'উৎসব ছুটি', 'days_per_year' => 11, 'is_paid' => true],
        ]);

        // Wage grades — gross figures as given by the factory owner, effective Dec 2026.
        // Component split (basic, house rent, medical, conveyance, food) is left for the admin to fill from the gazette.
        $grades = [['Grade-1', 'গ্রেড-১', 21500], ['Grade-2', 'গ্রেড-২', 20000], ['Grade-3', 'গ্রেড-৩', 19200], ['Grade-4', 'গ্রেড-৪', 17000]];
        foreach ($grades as $i => [$name, $bn, $gross]) {
            $g = WageGrade::withoutGlobalScopes()->firstOrCreate(['company_id' => $cid, 'name' => $name], ['name_bn' => $bn, 'category' => 'worker', 'sort' => $i + 1]);
            if (! $g->versions()->exists()) {
                WageGradeVersion::create(['wage_grade_id' => $g->id, 'effective_from' => '2026-12-01', 'gross' => $gross, 'components_verified' => false, 'source_note' => 'Minimum wage entered at setup (Dec 2026). Fill the component split from the gazette.']);
            }
        }
        WageGrade::withoutGlobalScopes()->firstOrCreate(['company_id' => $cid, 'name' => 'Staff'], ['name_bn' => 'স্টাফ', 'category' => 'staff', 'sort' => 99]);

        $make(Shift::class, [
            ['name' => 'General (Day)', 'code' => 'G', 'start_time' => '08:00', 'end_time' => '17:00', 'break_minutes' => 60, 'grace_minutes' => 10],
            ['name' => 'Night', 'code' => 'N', 'start_time' => '20:00', 'end_time' => '05:00', 'break_minutes' => 60, 'grace_minutes' => 10, 'is_night' => true],
        ]);

        $make(DefectType::class, [
            ['name' => 'Broken stitch', 'name_bn' => 'সেলাই ছেঁড়া', 'severity' => 'major'],
            ['name' => 'Skip stitch', 'name_bn' => 'সেলাই বাদ', 'severity' => 'major'],
            ['name' => 'Uneven stitch', 'name_bn' => 'অসমান সেলাই', 'severity' => 'minor'],
            ['name' => 'Open seam', 'name_bn' => 'সেলাই খোলা', 'severity' => 'major'],
            ['name' => 'Oil / dirty spot', 'name_bn' => 'তেল/দাগ', 'severity' => 'minor'],
            ['name' => 'Measurement out of tolerance', 'name_bn' => 'মাপ ভুল', 'severity' => 'major'],
            ['name' => 'Fabric hole', 'name_bn' => 'কাপড় ছেঁড়া', 'severity' => 'critical'],
            ['name' => 'Wrong label', 'name_bn' => 'ভুল লেবেল', 'severity' => 'major'],
            ['name' => 'Puckering', 'name_bn' => 'কুঁচকানো', 'severity' => 'minor'],
            ['name' => 'Shading', 'name_bn' => 'রঙের তারতম্য', 'severity' => 'major'],
        ]);

        $heads = [
            ['code' => '1000', 'name' => 'Assets', 'type' => 'asset'],
            ['code' => '1100', 'name' => 'Cash in Hand', 'type' => 'asset', 'system_key' => 'cash'],
            ['code' => '1200', 'name' => 'Bank Accounts', 'type' => 'asset', 'system_key' => 'bank'],
            ['code' => '1300', 'name' => 'Accounts Receivable (Buyers)', 'type' => 'asset', 'system_key' => 'receivable'],
            ['code' => '1400', 'name' => 'Inventory - Raw Materials', 'type' => 'asset', 'system_key' => 'inventory'],
            ['code' => '1500', 'name' => 'Employee Advances', 'type' => 'asset', 'system_key' => 'advance'],
            ['code' => '2000', 'name' => 'Liabilities', 'type' => 'liability'],
            ['code' => '2100', 'name' => 'Accounts Payable (Suppliers)', 'type' => 'liability', 'system_key' => 'payable'],
            ['code' => '2200', 'name' => 'Salary & Wages Payable', 'type' => 'liability', 'system_key' => 'salary_payable'],
            ['code' => '2300', 'name' => 'Tax & Stamp Payable', 'type' => 'liability', 'system_key' => 'tax_payable'],
            ['code' => '3000', 'name' => 'Owners Equity', 'type' => 'equity'],
            ['code' => '4000', 'name' => 'Export Sales', 'type' => 'income', 'system_key' => 'sales'],
            ['code' => '4100', 'name' => 'Other Income', 'type' => 'income', 'system_key' => 'other_income'],
            ['code' => '5000', 'name' => 'Material Cost', 'type' => 'expense', 'system_key' => 'material_cost'],
            ['code' => '5100', 'name' => 'Salary & Wages', 'type' => 'expense', 'system_key' => 'salary_expense'],
            ['code' => '5110', 'name' => 'Overtime', 'type' => 'expense', 'system_key' => 'ot_expense'],
            ['code' => '5120', 'name' => 'Festival Bonus', 'type' => 'expense', 'system_key' => 'bonus_expense'],
            ['code' => '5200', 'name' => 'Utilities', 'type' => 'expense'],
            ['code' => '5300', 'name' => 'Factory Overhead', 'type' => 'expense'],
            ['code' => '5400', 'name' => 'Commercial & Shipping Expense', 'type' => 'expense'],
        ];
        $make(AccountHead::class, $heads);

        $make(TnaTemplate::class, [[
            'name' => 'Standard knit order (90 days)',
            'tasks' => [
                ['task' => 'Order confirmation & PO received', 'base' => 'order', 'days' => 0, 'duration' => 1, 'responsible' => 'Merchandiser'],
                ['task' => 'Fit sample submission', 'base' => 'order', 'days' => 10, 'duration' => 5, 'responsible' => 'Sample room'],
                ['task' => 'Fabric booking', 'base' => 'order', 'days' => 7, 'duration' => 3, 'responsible' => 'Merchandiser'],
                ['task' => 'Trims booking', 'base' => 'order', 'days' => 12, 'duration' => 3, 'responsible' => 'Merchandiser'],
                ['task' => 'Lab dip / strike-off approval', 'base' => 'order', 'days' => 15, 'duration' => 5, 'responsible' => 'Merchandiser'],
                ['task' => 'PP sample approval', 'base' => 'shipment', 'days' => 45, 'duration' => 7, 'responsible' => 'Merchandiser'],
                ['task' => 'Fabric in-house', 'base' => 'shipment', 'days' => 40, 'duration' => 3, 'responsible' => 'Store'],
                ['task' => 'Trims in-house', 'base' => 'shipment', 'days' => 35, 'duration' => 3, 'responsible' => 'Store'],
                ['task' => 'Cutting start', 'base' => 'shipment', 'days' => 30, 'duration' => 7, 'responsible' => 'Cutting'],
                ['task' => 'Sewing start', 'base' => 'shipment', 'days' => 25, 'duration' => 15, 'responsible' => 'Production'],
                ['task' => 'Finishing & packing', 'base' => 'shipment', 'days' => 10, 'duration' => 7, 'responsible' => 'Finishing'],
                ['task' => 'Final inspection', 'base' => 'shipment', 'days' => 3, 'duration' => 1, 'responsible' => 'QC'],
                ['task' => 'Ex-factory', 'base' => 'shipment', 'days' => 0, 'duration' => 1, 'responsible' => 'Commercial'],
            ],
        ]]);
    }
}
