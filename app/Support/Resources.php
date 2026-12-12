<?php

namespace App\Support;

use App\Models;

/**
 * Config-driven CRUD screens for master / setup data.
 *
 * Field keys: type (text, textarea, number, date, time, email, select, checkbox, image, file, color, repeater),
 * label, rules, options (array or closure), model + relation (for related selects), list (show in table),
 * filter (filter dropdown on list), col (1-3 grid span), default, help, step, fields (repeater sub fields).
 */
class Resources
{
    public static function all(): array
    {
        $yesNo = ['1' => 'Yes', '0' => 'No'];
        $m = fn (string $class, string $rel, string $label, array $extra = []) => array_merge(['type' => 'select', 'model' => $class, 'relation' => $rel, 'label' => $label], $extra);

        return [
            // ---------------- Organogram ----------------
            'companies' => [
                'model' => Models\Company::class, 'title' => 'Companies', 'perm' => 'settings', 'icon' => 'building', 'scoped' => false,
                'search' => ['name', 'name_bn'],
                'fields' => [
                    'name' => ['label' => 'Name (English)', 'rules' => 'required|max:190', 'list' => true],
                    'name_bn' => ['label' => 'Name (Bangla)', 'list' => true],
                    'short_code' => ['label' => 'Short code', 'list' => true],
                    'phone' => ['label' => 'Phone', 'list' => true],
                    'email' => ['type' => 'email', 'label' => 'Email'],
                    'website' => ['label' => 'Website'],
                    'bin_no' => ['label' => 'BIN / Trade licence no.'],
                    'address' => ['type' => 'textarea', 'label' => 'Address (English)'],
                    'address_bn' => ['type' => 'textarea', 'label' => 'Address (Bangla)'],
                    'logo' => ['type' => 'image', 'label' => 'Logo'],
                ],
            ],
            'factories' => [
                'model' => Models\Factory::class, 'title' => 'Factories', 'perm' => 'organogram', 'icon' => 'factory',
                'search' => ['name', 'name_bn', 'code'],
                'fields' => [
                    'name' => ['label' => 'Name (English)', 'rules' => 'required|max:190', 'list' => true],
                    'name_bn' => ['label' => 'Name (Bangla)', 'list' => true],
                    'code' => ['label' => 'Code', 'list' => true],
                    'phone' => ['label' => 'Phone', 'list' => true],
                    'address' => ['type' => 'textarea', 'label' => 'Address', 'col' => 3],
                ],
            ],
            'units' => [
                'model' => Models\Unit::class, 'title' => 'Units', 'perm' => 'organogram', 'icon' => 'grid', 'with' => ['factory'],
                'search' => ['name', 'name_bn', 'code'],
                'fields' => [
                    'factory_id' => $m(Models\Factory::class, 'factory', 'Factory', ['rules' => 'required', 'list' => true, 'filter' => true]),
                    'name' => ['label' => 'Name (English)', 'rules' => 'required|max:190', 'list' => true],
                    'name_bn' => ['label' => 'Name (Bangla)', 'list' => true],
                    'code' => ['label' => 'Code', 'list' => true],
                ],
            ],
            'departments' => [
                'model' => Models\Department::class, 'title' => 'Departments', 'perm' => 'organogram', 'icon' => 'layers',
                'search' => ['name', 'name_bn'],
                'fields' => [
                    'name' => ['label' => 'Name (English)', 'rules' => 'required|max:190', 'list' => true],
                    'name_bn' => ['label' => 'Name (Bangla)', 'list' => true],
                    'code' => ['label' => 'Code', 'list' => true],
                ],
            ],
            'sections' => [
                'model' => Models\Section::class, 'title' => 'Sections', 'perm' => 'organogram', 'icon' => 'list', 'with' => ['department'],
                'search' => ['name', 'name_bn'],
                'fields' => [
                    'department_id' => $m(Models\Department::class, 'department', 'Department', ['rules' => 'required', 'list' => true, 'filter' => true]),
                    'name' => ['label' => 'Name (English)', 'rules' => 'required|max:190', 'list' => true],
                    'name_bn' => ['label' => 'Name (Bangla)', 'list' => true],
                ],
            ],
            'lines' => [
                'model' => Models\Line::class, 'title' => 'Lines', 'perm' => 'organogram', 'icon' => 'list', 'with' => ['factory', 'unit', 'section'],
                'search' => ['name', 'code'],
                'fields' => [
                    'factory_id' => $m(Models\Factory::class, 'factory', 'Factory', ['rules' => 'required', 'list' => true, 'filter' => true]),
                    'unit_id' => $m(Models\Unit::class, 'unit', 'Unit', ['rules' => 'required', 'list' => true, 'filter' => true]),
                    'section_id' => $m(Models\Section::class, 'section', 'Section', ['list' => true]),
                    'name' => ['label' => 'Line name', 'rules' => 'required|max:100', 'list' => true],
                    'code' => ['label' => 'Code', 'list' => true],
                    'capacity_operators' => ['type' => 'number', 'label' => 'Operator capacity', 'list' => true],
                    'is_active' => ['type' => 'checkbox', 'label' => 'Active', 'default' => 1, 'list' => true],
                ],
            ],
            'designations' => [
                'model' => Models\Designation::class, 'title' => 'Designations', 'perm' => 'organogram', 'icon' => 'award', 'with' => ['department', 'wageGrade'],
                'search' => ['name', 'name_bn'],
                'fields' => [
                    'name' => ['label' => 'Name (English)', 'rules' => 'required|max:190', 'list' => true],
                    'name_bn' => ['label' => 'Name (Bangla)', 'list' => true],
                    'category' => ['type' => 'select', 'label' => 'Category', 'options' => ['worker' => 'Worker', 'staff' => 'Staff'], 'list' => true, 'filter' => true],
                    'department_id' => $m(Models\Department::class, 'department', 'Department', ['list' => true]),
                    'wage_grade_id' => $m(Models\WageGrade::class, 'wageGrade', 'Default wage grade', ['list' => true]),
                ],
            ],

            // ---------------- HR ----------------
            'job-applications' => [
                'model' => Models\JobApplication::class, 'title' => 'Recruitment', 'perm' => 'recruitment', 'icon' => 'user', 'with' => ['designation', 'department'],
                'search' => ['name', 'phone', 'nid'],
                'actions' => [
                    ['Appointment letter', 'recruitment.letter', 'printer', fn ($r) => in_array($r->status, ['selected', 'joined'])],
                    ['Join as employee', 'recruitment.join', 'user', fn ($r) => $r->status === 'selected' && ! $r->employee_id],
                ],
                'fields' => [
                    'name' => ['label' => 'Name (English)', 'rules' => 'required|max:190', 'list' => true],
                    'name_bn' => ['label' => 'Name (Bangla)'],
                    'father_name' => ['label' => "Father's name"],
                    'gender' => ['type' => 'select', 'label' => 'Gender', 'options' => ['female' => 'Female', 'male' => 'Male', 'other' => 'Other']],
                    'phone' => ['label' => 'Phone', 'list' => true],
                    'nid' => ['label' => 'NID / Birth certificate'],
                    'dob' => ['type' => 'date', 'label' => 'Date of birth', 'rules' => 'nullable|date|before:-18 years', 'help' => 'Applicants under 18 cannot be appointed.'],
                    'designation_id' => $m(Models\Designation::class, 'designation', 'Position', ['list' => true]),
                    'department_id' => $m(Models\Department::class, 'department', 'Department'),
                    'applied_at' => ['type' => 'date', 'label' => 'Applied on', 'default' => fn () => now()->toDateString(), 'list' => true],
                    'interview_date' => ['type' => 'date', 'label' => 'Interview date', 'list' => true],
                    'interview_score' => ['type' => 'number', 'label' => 'Interview score (0-100)'],
                    'status' => ['type' => 'select', 'label' => 'Status', 'options' => ['applied' => 'Applied', 'shortlisted' => 'Shortlisted', 'interviewed' => 'Interviewed', 'selected' => 'Selected', 'rejected' => 'Rejected', 'joined' => 'Joined'], 'list' => true, 'filter' => true, 'badge' => true],
                    'wage_grade_id' => $m(Models\WageGrade::class, 'wageGrade', 'Wage grade'),
                    'offered_gross' => ['type' => 'number', 'label' => 'Offered gross salary', 'step' => '0.01'],
                    'expected_joining' => ['type' => 'date', 'label' => 'Expected joining date'],
                    'address' => ['type' => 'textarea', 'label' => 'Address', 'col' => 3],
                    'notes' => ['type' => 'textarea', 'label' => 'Notes', 'col' => 3],
                ],
            ],
            'leave-types' => [
                'model' => Models\LeaveType::class, 'title' => 'Leave Types', 'perm' => 'leave', 'icon' => 'calendar',
                'note' => 'Defaults follow the Bangladesh Labour Act; every rule can be edited.',
                'fields' => [
                    'code' => ['label' => 'Code', 'rules' => 'required|max:10', 'list' => true],
                    'name' => ['label' => 'Name (English)', 'rules' => 'required', 'list' => true],
                    'name_bn' => ['label' => 'Name (Bangla)', 'list' => true],
                    'days_per_year' => ['type' => 'number', 'label' => 'Days per year', 'step' => '0.5', 'list' => true],
                    'is_paid' => ['type' => 'checkbox', 'label' => 'Paid leave', 'default' => 1, 'list' => true],
                    'is_earned' => ['type' => 'checkbox', 'label' => 'Earned by working days (EL)'],
                    'earn_per_days' => ['type' => 'number', 'label' => '1 day earned per N working days', 'list' => true],
                    'max_accumulate' => ['type' => 'number', 'label' => 'Maximum accumulation (days)'],
                    'encashable' => ['type' => 'checkbox', 'label' => 'Encashable'],
                    'min_service_days' => ['type' => 'number', 'label' => 'Minimum service (days) before eligible'],
                    'gender' => ['type' => 'select', 'label' => 'Only for', 'options' => ['' => 'All', 'female' => 'Female', 'male' => 'Male']],
                    'max_per_application' => ['type' => 'number', 'label' => 'Maximum days per application'],
                    'notes' => ['type' => 'textarea', 'label' => 'Notes', 'col' => 3],
                ],
            ],

            // ---------------- Attendance ----------------
            'shifts' => [
                'model' => Models\Shift::class, 'title' => 'Shifts', 'perm' => 'shifts', 'icon' => 'clock',
                'fields' => [
                    'name' => ['label' => 'Shift name', 'rules' => 'required', 'list' => true],
                    'code' => ['label' => 'Code', 'list' => true],
                    'start_time' => ['type' => 'time', 'label' => 'Start time', 'rules' => 'required', 'list' => true],
                    'end_time' => ['type' => 'time', 'label' => 'End time', 'rules' => 'required', 'list' => true],
                    'break_minutes' => ['type' => 'number', 'label' => 'Break (minutes)', 'default' => 60, 'list' => true],
                    'grace_minutes' => ['type' => 'number', 'label' => 'Late grace (minutes)', 'default' => 10],
                    'early_out_grace' => ['type' => 'number', 'label' => 'Early-out grace (minutes)', 'default' => 0],
                    'half_day_hours' => ['type' => 'number', 'label' => 'Half day if worked less than (hours)', 'step' => '0.5', 'default' => 4],
                    'is_night' => ['type' => 'checkbox', 'label' => 'Night shift (crosses midnight)', 'list' => true],
                ],
            ],
            'holidays' => [
                'model' => Models\Holiday::class, 'title' => 'Holidays', 'perm' => 'shifts', 'icon' => 'calendar', 'order' => ['date', 'desc'],
                'fields' => [
                    'date' => ['type' => 'date', 'label' => 'Date', 'rules' => 'required|date', 'list' => true],
                    'name' => ['label' => 'Holiday', 'rules' => 'required', 'list' => true],
                    'type' => ['type' => 'select', 'label' => 'Type', 'options' => ['festival' => 'Festival', 'govt' => 'Government', 'general' => 'General', 'weekend_swap' => 'Weekend swap (working day)'], 'list' => true, 'filter' => true],
                ],
            ],
            'attendance-devices' => [
                'model' => Models\AttendanceDevice::class, 'title' => 'Devices', 'perm' => 'attendance', 'icon' => 'fingerprint',
                'note' => 'Each device gets an API token. Devices or middleware push punches to /api/attendance/push with header X-Device-Token.',
                'fields' => [
                    'name' => ['label' => 'Device name', 'rules' => 'required', 'list' => true],
                    'serial_no' => ['label' => 'Serial no.', 'list' => true],
                    'location' => ['label' => 'Location', 'list' => true],
                    'type' => ['type' => 'select', 'label' => 'Type', 'options' => ['in_out' => 'In / Out', 'gate' => 'Gate'], 'list' => true],
                    'api_token' => ['label' => 'API token', 'list' => true, 'readonly' => true, 'default' => fn () => \Illuminate\Support\Str::random(40)],
                    'last_push_at' => ['type' => 'datetime-display', 'label' => 'Last push', 'list' => true, 'readonly' => true],
                ],
            ],

            // ---------------- Payroll ----------------
            'payroll-adjustments' => [
                'model' => Models\PayrollAdjustment::class, 'title' => 'Adjustments', 'perm' => 'payroll', 'icon' => 'edit', 'with' => ['employee'],
                'note' => 'Production incentive, arrear, fine and other one-off earnings or deductions for a month.',
                'fields' => [
                    'employee_id' => $m(Models\Employee::class, 'employee', 'Employee', ['rules' => 'required', 'list' => true, 'searchable' => true]),
                    'month' => ['type' => 'month', 'label' => 'Month', 'rules' => 'required', 'list' => true, 'default' => fn () => now()->format('Y-m')],
                    'type' => ['type' => 'select', 'label' => 'Type', 'options' => ['earning' => 'Earning', 'deduction' => 'Deduction'], 'list' => true, 'filter' => true],
                    'head' => ['type' => 'select', 'label' => 'Head', 'options' => ['incentive' => 'Production incentive', 'arrear' => 'Arrear', 'other' => 'Other', 'fine' => 'Fine', 'canteen' => 'Canteen'], 'list' => true, 'filter' => true],
                    'amount' => ['type' => 'number', 'label' => 'Amount', 'step' => '0.01', 'rules' => 'required|numeric|min:0', 'list' => true],
                    'note' => ['label' => 'Note', 'list' => true],
                ],
            ],
            'loans' => [
                'model' => Models\Loan::class, 'title' => 'Advance & Loans', 'perm' => 'payroll', 'icon' => 'banknote', 'with' => ['employee'],
                'fields' => [
                    'employee_id' => $m(Models\Employee::class, 'employee', 'Employee', ['rules' => 'required', 'list' => true, 'searchable' => true]),
                    'type' => ['type' => 'select', 'label' => 'Type', 'options' => ['advance' => 'Salary advance', 'loan' => 'Loan'], 'list' => true, 'filter' => true],
                    'amount' => ['type' => 'number', 'label' => 'Amount', 'step' => '0.01', 'rules' => 'required|numeric|min:1', 'list' => true],
                    'installment' => ['type' => 'number', 'label' => 'Monthly installment', 'step' => '0.01', 'rules' => 'required|numeric|min:1', 'list' => true],
                    'start_month' => ['type' => 'month', 'label' => 'Deduct from month', 'rules' => 'required', 'list' => true],
                    'paid_amount' => ['type' => 'number', 'label' => 'Recovered so far', 'list' => true, 'readonly' => true],
                    'status' => ['type' => 'select', 'label' => 'Status', 'options' => ['running' => 'Running', 'closed' => 'Closed'], 'list' => true, 'filter' => true, 'badge' => true],
                    'note' => ['label' => 'Note'],
                ],
            ],

            // ---------------- Merchandising ----------------
            'buyers' => [
                'model' => Models\Buyer::class, 'title' => 'Buyers', 'perm' => 'merchandising', 'icon' => 'users', 'search' => ['name', 'code', 'country'],
                'fields' => self::partyFields(),
            ],
            'brands' => [
                'model' => Models\Brand::class, 'title' => 'Brands', 'perm' => 'merchandising', 'icon' => 'award', 'with' => ['buyer'],
                'fields' => [
                    'buyer_id' => $m(Models\Buyer::class, 'buyer', 'Buyer', ['list' => true, 'filter' => true]),
                    'name' => ['label' => 'Brand', 'rules' => 'required', 'list' => true],
                ],
            ],
            'seasons' => [
                'model' => Models\Season::class, 'title' => 'Seasons', 'perm' => 'merchandising', 'icon' => 'calendar',
                'fields' => [
                    'name' => ['label' => 'Season', 'rules' => 'required', 'list' => true],
                    'code' => ['label' => 'Code', 'list' => true],
                    'year' => ['type' => 'number', 'label' => 'Year', 'list' => true],
                ],
            ],
            'agents' => [
                'model' => Models\Agent::class, 'title' => 'Agents', 'perm' => 'merchandising', 'icon' => 'user',
                'fields' => self::partyFields() + ['commission_pct' => ['type' => 'number', 'label' => 'Commission %', 'step' => '0.01', 'list' => true]],
            ],
            'styles' => [
                'model' => Models\Style::class, 'title' => 'Styles', 'perm' => 'merchandising', 'icon' => 'shirt', 'with' => ['buyer', 'season'],
                'search' => ['style_no', 'description'],
                'fields' => [
                    'image' => ['type' => 'image', 'label' => 'Style image', 'list' => true],
                    'style_no' => ['label' => 'Style no.', 'rules' => 'required', 'list' => true],
                    'description' => ['label' => 'Description', 'list' => true],
                    'buyer_id' => $m(Models\Buyer::class, 'buyer', 'Buyer', ['rules' => 'required', 'list' => true, 'filter' => true]),
                    'brand_id' => $m(Models\Brand::class, 'brand', 'Brand'),
                    'season_id' => $m(Models\Season::class, 'season', 'Season', ['list' => true]),
                    'agent_id' => $m(Models\Agent::class, 'agent', 'Agent'),
                    'product_type' => ['label' => 'Product type (T-shirt, Polo, Denim...)'],
                    'fabric_details' => ['label' => 'Fabric details'],
                    'smv' => ['type' => 'number', 'label' => 'SMV (minutes)', 'step' => '0.01', 'list' => true],
                ],
            ],
            'samples' => [
                'model' => Models\Sample::class, 'title' => 'Samples', 'perm' => 'merchandising', 'icon' => 'clipboard', 'with' => ['style', 'order'],
                'fields' => [
                    'style_id' => $m(Models\Style::class, 'style', 'Style', ['rules' => 'required', 'list' => true]),
                    'order_id' => $m(Models\Order::class, 'order', 'Order'),
                    'type' => ['type' => 'select', 'label' => 'Sample type', 'options' => ['proto' => 'Proto', 'fit' => 'Fit', 'size_set' => 'Size set', 'pp' => 'PP (pre-production)', 'shipment' => 'Shipment', 'photo' => 'Photo'], 'list' => true, 'filter' => true],
                    'sent_date' => ['type' => 'date', 'label' => 'Sent on', 'list' => true],
                    'feedback_date' => ['type' => 'date', 'label' => 'Feedback on', 'list' => true],
                    'status' => ['type' => 'select', 'label' => 'Status', 'options' => ['in_progress' => 'In progress', 'sent' => 'Sent', 'approved' => 'Approved', 'rejected' => 'Rejected', 'resubmit' => 'Resubmit'], 'list' => true, 'filter' => true, 'badge' => true],
                    'comments' => ['type' => 'textarea', 'label' => 'Buyer comments', 'col' => 3],
                ],
            ],
            'tna-templates' => [
                'model' => Models\TnaTemplate::class, 'title' => 'TNA Templates', 'perm' => 'merchandising', 'icon' => 'list',
                'fields' => [
                    'name' => ['label' => 'Template name', 'rules' => 'required', 'list' => true, 'col' => 3],
                    'tasks' => ['type' => 'repeater', 'label' => 'Tasks', 'col' => 3, 'help' => 'Days are counted from the order date (base "order") or backwards from the shipment date (base "shipment").', 'fields' => [
                        'task' => ['label' => 'Task'],
                        'base' => ['label' => 'Base', 'type' => 'select', 'options' => ['order' => 'After order date', 'shipment' => 'Before shipment']],
                        'days' => ['label' => 'Days', 'type' => 'number'],
                        'duration' => ['label' => 'Duration (days)', 'type' => 'number'],
                        'responsible' => ['label' => 'Responsible'],
                    ]],
                ],
            ],

            // ---------------- Procurement / inventory ----------------
            'suppliers' => [
                'model' => Models\Supplier::class, 'title' => 'Suppliers', 'perm' => 'procurement', 'icon' => 'truck', 'search' => ['name', 'code', 'phone'],
                'fields' => [
                    'name' => ['label' => 'Name', 'rules' => 'required', 'list' => true],
                    'code' => ['label' => 'Code', 'list' => true],
                    'type' => ['type' => 'select', 'label' => 'Supplies', 'options' => ['fabric' => 'Fabric', 'trims' => 'Trims & accessories', 'general' => 'General', 'service' => 'Service'], 'list' => true, 'filter' => true],
                    'contact_person' => ['label' => 'Contact person'],
                    'phone' => ['label' => 'Phone', 'list' => true],
                    'email' => ['type' => 'email', 'label' => 'Email'],
                    'address' => ['type' => 'textarea', 'label' => 'Address', 'col' => 3],
                ],
            ],
            'items' => [
                'model' => Models\Item::class, 'title' => 'Items', 'perm' => 'inventory', 'icon' => 'list', 'search' => ['name', 'code'],
                'fields' => [
                    'category' => ['type' => 'select', 'label' => 'Store', 'options' => ['fabric' => 'Fabric', 'trims' => 'Trims & accessories', 'general' => 'General'], 'rules' => 'required', 'list' => true, 'filter' => true],
                    'name' => ['label' => 'Item name', 'rules' => 'required', 'list' => true],
                    'code' => ['label' => 'Code', 'list' => true],
                    'uom' => ['type' => 'select', 'label' => 'Unit', 'options' => ['pcs' => 'pcs', 'yds' => 'yds', 'kg' => 'kg', 'mtr' => 'mtr', 'roll' => 'roll', 'cone' => 'cone', 'gross' => 'gross', 'dozen' => 'dozen', 'box' => 'box', 'set' => 'set', 'ltr' => 'ltr'], 'list' => true],
                    'reorder_level' => ['type' => 'number', 'label' => 'Re-order level', 'step' => '0.01', 'list' => true],
                ],
            ],
            'btb-lcs' => [
                'model' => Models\BtbLc::class, 'title' => 'Back-to-back LC', 'perm' => 'procurement', 'icon' => 'file', 'with' => ['supplier', 'exportLc'],
                'fields' => [
                    'lc_no' => ['label' => 'BTB LC no.', 'rules' => 'required', 'list' => true],
                    'export_lc_id' => $m(Models\ExportLc::class, 'exportLc', 'Master export LC', ['list' => true]),
                    'supplier_id' => $m(Models\Supplier::class, 'supplier', 'Supplier', ['list' => true]),
                    'bank' => ['label' => 'Bank'],
                    'value' => ['type' => 'number', 'label' => 'Value', 'step' => '0.01', 'list' => true],
                    'currency' => ['type' => 'select', 'label' => 'Currency', 'options' => ['USD' => 'USD', 'BDT' => 'BDT', 'EUR' => 'EUR']],
                    'open_date' => ['type' => 'date', 'label' => 'Opening date', 'list' => true],
                    'expiry_date' => ['type' => 'date', 'label' => 'Expiry date', 'list' => true],
                    'status' => ['type' => 'select', 'label' => 'Status', 'options' => ['open' => 'Open', 'accepted' => 'Accepted', 'paid' => 'Paid', 'closed' => 'Closed'], 'list' => true, 'badge' => true],
                ],
            ],

            // ---------------- Production / QC ----------------
            'operations' => [
                'model' => Models\Operation::class, 'title' => 'Operations & SMV', 'perm' => 'production', 'icon' => 'tool', 'with' => ['style'],
                'note' => 'Piece rate is the taka paid per piece for this operation (used by piece-rate payroll).',
                'fields' => [
                    'style_id' => $m(Models\Style::class, 'style', 'Style', ['list' => true, 'filter' => true]),
                    'name' => ['label' => 'Operation', 'rules' => 'required', 'list' => true],
                    'machine' => ['label' => 'Machine', 'list' => true],
                    'smv' => ['type' => 'number', 'label' => 'SMV', 'step' => '0.001', 'list' => true],
                    'rate' => ['type' => 'number', 'label' => 'Piece rate (Tk per pc)', 'step' => '0.0001', 'list' => true],
                ],
            ],
            'cartons' => [
                'model' => Models\Carton::class, 'title' => 'Cartons', 'perm' => 'production', 'icon' => 'box', 'with' => ['order'],
                'fields' => [
                    'order_id' => $m(Models\Order::class, 'order', 'Order', ['rules' => 'required', 'list' => true, 'filter' => true]),
                    'carton_from' => ['type' => 'number', 'label' => 'Carton no. from', 'rules' => 'required|integer', 'list' => true],
                    'carton_to' => ['type' => 'number', 'label' => 'Carton no. to', 'rules' => 'required|integer', 'list' => true],
                    'color' => ['label' => 'Color', 'list' => true],
                    'size_ratio' => ['label' => 'Size / ratio (e.g. S2 M4 L4 XL2)', 'list' => true],
                    'pcs_per_carton' => ['type' => 'number', 'label' => 'Pcs per carton', 'rules' => 'required|integer|min:1', 'list' => true],
                    'net_weight' => ['type' => 'number', 'label' => 'Net weight (kg)', 'step' => '0.01'],
                    'gross_weight' => ['type' => 'number', 'label' => 'Gross weight (kg)', 'step' => '0.01'],
                    'cbm' => ['type' => 'number', 'label' => 'CBM', 'step' => '0.001'],
                ],
            ],
            'defect-types' => [
                'model' => Models\DefectType::class, 'title' => 'Defect Types', 'perm' => 'qc', 'icon' => 'alert',
                'fields' => [
                    'name' => ['label' => 'Name (English)', 'rules' => 'required', 'list' => true],
                    'name_bn' => ['label' => 'Name (Bangla)', 'list' => true],
                    'severity' => ['type' => 'select', 'label' => 'Severity', 'options' => ['critical' => 'Critical', 'major' => 'Major', 'minor' => 'Minor'], 'list' => true, 'filter' => true],
                ],
            ],

            // ---------------- Commercial ----------------
            'export-lcs' => [
                'model' => Models\ExportLc::class, 'title' => 'Export LC', 'perm' => 'commercial', 'icon' => 'file', 'with' => ['buyer'],
                'search' => ['lc_no', 'bank'],
                'fields' => [
                    'lc_no' => ['label' => 'LC / Contract no.', 'rules' => 'required', 'list' => true],
                    'buyer_id' => $m(Models\Buyer::class, 'buyer', 'Buyer', ['list' => true, 'filter' => true]),
                    'bank' => ['label' => 'Bank', 'list' => true],
                    'issue_date' => ['type' => 'date', 'label' => 'Issue date', 'list' => true],
                    'last_shipment_date' => ['type' => 'date', 'label' => 'Last shipment date'],
                    'expiry_date' => ['type' => 'date', 'label' => 'Expiry date', 'list' => true],
                    'value' => ['type' => 'number', 'label' => 'Value', 'step' => '0.01', 'list' => true],
                    'currency' => ['type' => 'select', 'label' => 'Currency', 'options' => ['USD' => 'USD', 'EUR' => 'EUR', 'GBP' => 'GBP']],
                    'status' => ['type' => 'select', 'label' => 'Status', 'options' => ['open' => 'Open', 'amended' => 'Amended', 'realized' => 'Realized', 'closed' => 'Closed'], 'list' => true, 'badge' => true],
                ],
            ],
            'proforma-invoices' => [
                'model' => Models\ProformaInvoice::class, 'title' => 'Proforma Invoice', 'perm' => 'commercial', 'icon' => 'file', 'with' => ['buyer', 'order'],
                'actions' => [['Print', 'commercial.pi', 'printer', fn () => true]],
                'fields' => [
                    'pi_no' => ['label' => 'PI no.', 'rules' => 'required', 'list' => true],
                    'date' => ['type' => 'date', 'label' => 'Date', 'rules' => 'required', 'list' => true, 'default' => fn () => now()->toDateString()],
                    'buyer_id' => $m(Models\Buyer::class, 'buyer', 'Buyer', ['list' => true]),
                    'order_id' => $m(Models\Order::class, 'order', 'Order', ['list' => true]),
                    'export_lc_id' => $m(Models\ExportLc::class, 'exportLc', 'Export LC'),
                    'quantity' => ['type' => 'number', 'label' => 'Quantity (pcs)', 'list' => true],
                    'unit_price' => ['type' => 'number', 'label' => 'Unit price', 'step' => '0.0001'],
                    'amount' => ['type' => 'number', 'label' => 'Amount (blank = qty x price)', 'step' => '0.01', 'list' => true],
                    'currency' => ['type' => 'select', 'label' => 'Currency', 'options' => ['USD' => 'USD', 'EUR' => 'EUR', 'GBP' => 'GBP']],
                    'terms' => ['type' => 'textarea', 'label' => 'Terms', 'col' => 3],
                ],
            ],
            'commercial-invoices' => [
                'model' => Models\CommercialInvoice::class, 'title' => 'Commercial Invoice', 'perm' => 'commercial', 'icon' => 'file', 'with' => ['buyer', 'order'],
                'actions' => [['Invoice', 'commercial.invoice', 'printer', fn () => true], ['Packing list', 'commercial.packing', 'box', fn () => true]],
                'fields' => [
                    'invoice_no' => ['label' => 'Invoice no.', 'rules' => 'required', 'list' => true],
                    'date' => ['type' => 'date', 'label' => 'Date', 'rules' => 'required', 'list' => true, 'default' => fn () => now()->toDateString()],
                    'buyer_id' => $m(Models\Buyer::class, 'buyer', 'Buyer', ['list' => true]),
                    'order_id' => $m(Models\Order::class, 'order', 'Order', ['list' => true]),
                    'export_lc_id' => $m(Models\ExportLc::class, 'exportLc', 'Export LC'),
                    'exp_no' => ['label' => 'EXP no.'],
                    'vessel' => ['label' => 'Vessel / Flight'],
                    'port_of_loading' => ['label' => 'Port of loading', 'default' => 'Chattogram'],
                    'destination' => ['label' => 'Destination'],
                    'quantity' => ['type' => 'number', 'label' => 'Quantity (pcs)', 'list' => true],
                    'unit_price' => ['type' => 'number', 'label' => 'Unit price', 'step' => '0.0001'],
                    'amount' => ['type' => 'number', 'label' => 'Amount (blank = qty x price)', 'step' => '0.01', 'list' => true],
                    'currency' => ['type' => 'select', 'label' => 'Currency', 'options' => ['USD' => 'USD', 'EUR' => 'EUR', 'GBP' => 'GBP']],
                    'cartons' => ['type' => 'number', 'label' => 'Cartons'],
                    'net_weight' => ['type' => 'number', 'label' => 'Net weight (kg)', 'step' => '0.01'],
                    'gross_weight' => ['type' => 'number', 'label' => 'Gross weight (kg)', 'step' => '0.01'],
                ],
            ],
            'shipments' => [
                'model' => Models\Shipment::class, 'title' => 'Shipment Schedule', 'perm' => 'commercial', 'icon' => 'ship', 'with' => ['order'], 'order' => ['planned_date', 'asc'],
                'fields' => [
                    'order_id' => $m(Models\Order::class, 'order', 'Order', ['rules' => 'required', 'list' => true]),
                    'planned_date' => ['type' => 'date', 'label' => 'Planned ex-factory', 'rules' => 'required', 'list' => true],
                    'ex_factory_date' => ['type' => 'date', 'label' => 'Actual ex-factory', 'list' => true],
                    'mode' => ['type' => 'select', 'label' => 'Mode', 'options' => ['sea' => 'Sea', 'air' => 'Air', 'road' => 'Road'], 'list' => true],
                    'quantity' => ['type' => 'number', 'label' => 'Quantity', 'list' => true],
                    'commercial_invoice_id' => $m(Models\CommercialInvoice::class, 'commercialInvoice', 'Commercial invoice'),
                    'status' => ['type' => 'select', 'label' => 'Status', 'options' => ['planned' => 'Planned', 'booked' => 'Booked', 'shipped' => 'Shipped', 'delayed' => 'Delayed'], 'list' => true, 'filter' => true, 'badge' => true],
                    'remarks' => ['label' => 'Remarks'],
                ],
            ],

            // ---------------- Accounts ----------------
            'account-heads' => [
                'model' => Models\AccountHead::class, 'title' => 'Chart of Accounts', 'perm' => 'accounts', 'icon' => 'list', 'with' => ['parent'], 'order' => ['code', 'asc'],
                'search' => ['code', 'name'],
                'fields' => [
                    'code' => ['label' => 'Code', 'rules' => 'required', 'list' => true],
                    'name' => ['label' => 'Account name', 'rules' => 'required', 'list' => true],
                    'type' => ['type' => 'select', 'label' => 'Type', 'options' => ['asset' => 'Asset', 'liability' => 'Liability', 'equity' => 'Equity', 'income' => 'Income', 'expense' => 'Expense'], 'rules' => 'required', 'list' => true, 'filter' => true],
                    'parent_id' => $m(Models\AccountHead::class, 'parent', 'Parent account', ['list' => true]),
                ],
            ],

            // ---------------- Compliance ----------------
            'fire-drills' => [
                'model' => Models\FireDrill::class, 'title' => 'Fire Drills', 'perm' => 'compliance', 'icon' => 'flame', 'with' => ['factory'], 'order' => ['date', 'desc'],
                'fields' => [
                    'factory_id' => $m(Models\Factory::class, 'factory', 'Factory', ['list' => true]),
                    'date' => ['type' => 'date', 'label' => 'Date', 'rules' => 'required', 'list' => true],
                    'start_time' => ['type' => 'time', 'label' => 'Start time'],
                    'evacuation_minutes' => ['type' => 'number', 'label' => 'Evacuation time (minutes)', 'step' => '0.1', 'list' => true],
                    'participants' => ['type' => 'number', 'label' => 'Participants', 'list' => true],
                    'conducted_by' => ['label' => 'Conducted by', 'list' => true],
                    'observations' => ['type' => 'textarea', 'label' => 'Observations', 'col' => 3],
                ],
            ],
            'trainings' => [
                'model' => Models\Training::class, 'title' => 'Trainings', 'perm' => 'compliance', 'icon' => 'book', 'order' => ['date', 'desc'],
                'fields' => [
                    'title' => ['label' => 'Training title', 'rules' => 'required', 'list' => true],
                    'date' => ['type' => 'date', 'label' => 'Date', 'rules' => 'required', 'list' => true],
                    'topic' => ['label' => 'Topic', 'list' => true],
                    'trainer' => ['label' => 'Trainer', 'list' => true],
                    'participants' => ['type' => 'number', 'label' => 'Participants', 'list' => true],
                    'duration_hours' => ['type' => 'number', 'label' => 'Duration (hours)', 'step' => '0.5'],
                    'notes' => ['type' => 'textarea', 'label' => 'Notes', 'col' => 3],
                ],
            ],
            'compliance-documents' => [
                'model' => Models\ComplianceDocument::class, 'title' => 'Documents & Licences', 'perm' => 'compliance', 'icon' => 'file', 'with' => ['factory'], 'order' => ['expiry_date', 'asc'],
                'fields' => [
                    'title' => ['label' => 'Document', 'rules' => 'required', 'list' => true],
                    'factory_id' => $m(Models\Factory::class, 'factory', 'Factory', ['list' => true]),
                    'doc_no' => ['label' => 'Document no.', 'list' => true],
                    'issued_by' => ['label' => 'Issued by'],
                    'issue_date' => ['type' => 'date', 'label' => 'Issue date'],
                    'expiry_date' => ['type' => 'date', 'label' => 'Expiry date', 'list' => true, 'expiry' => true],
                    'alert_days' => ['type' => 'number', 'label' => 'Alert before (days)', 'default' => 30],
                    'file_path' => ['type' => 'file', 'label' => 'Scan / file'],
                ],
            ],
        ];
    }

    protected static function partyFields(): array
    {
        return [
            'name' => ['label' => 'Name', 'rules' => 'required', 'list' => true],
            'code' => ['label' => 'Code', 'list' => true],
            'country' => ['label' => 'Country', 'list' => true],
            'contact_person' => ['label' => 'Contact person'],
            'email' => ['type' => 'email', 'label' => 'Email'],
            'phone' => ['label' => 'Phone', 'list' => true],
        ];
    }

    public static function get(string $key): array
    {
        $all = static::all();
        abort_unless(isset($all[$key]), 404);
        $spec = $all[$key];
        $spec['key'] = $key;
        foreach ($spec['fields'] as $k => &$f) {
            $f['type'] ??= 'text';
            $f['name'] = $k;
        }

        return $spec;
    }

    /** Options for a select field as [value => label]. */
    public static function options(array $f): array
    {
        if (isset($f['model'])) {
            $cls = $f['model'];
            $q = $cls::query();
            if ($cls === Models\Employee::class) {
                $q->active()->orderBy('employee_code');
            } elseif ($cls === Models\Order::class) {
                $q->with('style')->orderByDesc('id');
            } else {
                $q->orderBy((new $cls)->getTable() === 'account_heads' ? 'code' : 'id');
            }

            return $q->limit(3000)->get()->mapWithKeys(fn ($r) => [$r->id => $r->label])->all();
        }
        $o = $f['options'] ?? [];
        if ($o instanceof \Closure) {
            $o = $o();
        }

        return collect($o)->map(fn ($v) => __($v))->all();
    }
}
