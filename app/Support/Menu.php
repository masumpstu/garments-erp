<?php

namespace App\Support;

/**
 * Sidebar menu. Each item: [label, route name, params, icon, permission].
 */
class Menu
{
    public static function groups(): array
    {
        $r = fn ($res) => ['res.index', ['resource' => $res]];

        return [
            ['label' => 'Dashboard', 'icon' => 'home', 'items' => [
                ['Dashboard', 'dashboard', [], 'home', 'dashboard.view'],
                ['My Portal', 'my.home', [], 'user', 'self_service.view'],
            ]],
            ['label' => 'Human Resource', 'icon' => 'users', 'items' => [
                ['Employees', 'employees.index', [], 'users', 'employees.view'],
                ['Recruitment', ...$r('job-applications'), 'user', 'recruitment.view'],
                ['HR Actions & Letters', 'hr-actions.index', [], 'file', 'hr_actions.view'],
                ['ID Cards', 'employees.id-cards', [], 'id', 'employees.view'],
                ['Leave Applications', 'leaves.index', [], 'calendar', 'leave.view'],
                ['Leave Balance', 'leaves.balances', [], 'list', 'leave.view'],
                ['Earned Leave Encashment', 'leaves.encashments', [], 'banknote', 'leave.view'],
                ['Separation & Settlement', 'separations.index', [], 'logout', 'separation.view'],
                ['Leave Types', ...$r('leave-types'), 'settings', 'leave.edit'],
            ]],
            ['label' => 'Organogram', 'icon' => 'building', 'items' => [
                ['Organogram Chart', 'organogram', [], 'layers', 'organogram.view'],
                ['Companies', ...$r('companies'), 'building', 'settings.edit'],
                ['Factories', ...$r('factories'), 'factory', 'organogram.view'],
                ['Units', ...$r('units'), 'grid', 'organogram.view'],
                ['Departments', ...$r('departments'), 'layers', 'organogram.view'],
                ['Sections', ...$r('sections'), 'list', 'organogram.view'],
                ['Lines', ...$r('lines'), 'list', 'organogram.view'],
                ['Designations', ...$r('designations'), 'award', 'organogram.view'],
            ]],
            ['label' => 'Attendance', 'icon' => 'clock', 'items' => [
                ['Daily Attendance', 'attendance.index', [], 'clock', 'attendance.view'],
                ['Import / Device Data', 'attendance.import', [], 'upload', 'attendance.create'],
                ['Process Attendance', 'attendance.process', [], 'refresh', 'attendance.edit'],
                ['Corrections', 'attendance.corrections', [], 'edit', 'attendance.view'],
                ['OT Approvals', 'ot-approvals.index', [], 'check-circle', 'attendance.view'],
                ['Roster', 'rosters.index', [], 'calendar', 'shifts.view'],
                ['Shifts', ...$r('shifts'), 'clock', 'shifts.view'],
                ['Holidays', ...$r('holidays'), 'calendar', 'shifts.view'],
                ['Devices', ...$r('attendance-devices'), 'fingerprint', 'attendance.edit'],
                ['Attendance Reports', 'attendance.reports', [], 'printer', 'attendance.view'],
            ]],
            ['label' => 'Payroll', 'icon' => 'wallet', 'items' => [
                ['Payroll Runs', 'payroll.index', [], 'wallet', 'payroll.view'],
                ['Wage Grades', 'wage-grades.index', [], 'layers', 'wage_grades.view'],
                ['Adjustments', ...$r('payroll-adjustments'), 'edit', 'payroll.view'],
                ['Advance & Loans', ...$r('loans'), 'banknote', 'payroll.view'],
                ['Festival Bonus', 'bonus.index', [], 'award', 'payroll.view'],
                ['Annual Increment', 'increments.index', [], 'chart', 'payroll.view'],
                ['Piece Rate Work', 'piece-works.index', [], 'scissors', 'payroll.view'],
                ['Payroll Reports', 'payroll.reports', [], 'printer', 'payroll.view'],
            ]],
            ['label' => 'Merchandising', 'icon' => 'shirt', 'items' => [
                ['Orders', 'orders.index', [], 'shirt', 'merchandising.view'],
                ['Styles', ...$r('styles'), 'shirt', 'merchandising.view'],
                ['TNA Calendar', 'tna.index', [], 'calendar', 'merchandising.view'],
                ['Samples', ...$r('samples'), 'clipboard', 'merchandising.view'],
                ['TNA Templates', ...$r('tna-templates'), 'list', 'merchandising.edit'],
                ['Buyers', ...$r('buyers'), 'users', 'merchandising.view'],
                ['Brands', ...$r('brands'), 'award', 'merchandising.view'],
                ['Seasons', ...$r('seasons'), 'calendar', 'merchandising.view'],
                ['Agents', ...$r('agents'), 'user', 'merchandising.view'],
            ]],
            ['label' => 'Procurement & Store', 'icon' => 'box', 'items' => [
                ['Requisitions', 'requisitions.index', [], 'clipboard', 'procurement.view'],
                ['Purchase Orders', 'purchase-orders.index', [], 'file', 'procurement.view'],
                ['Goods Receive (GRN)', 'grns.index', [], 'download', 'inventory.view'],
                ['Issue / Return / Transfer', 'stock-issues.index', [], 'upload', 'inventory.view'],
                ['Stock Report', 'stock.index', [], 'box', 'inventory.view'],
                ['Items', ...$r('items'), 'list', 'inventory.view'],
                ['Suppliers', ...$r('suppliers'), 'truck', 'procurement.view'],
                ['Back-to-back LC', ...$r('btb-lcs'), 'file', 'procurement.view'],
            ]],
            ['label' => 'Production', 'icon' => 'factory', 'items' => [
                ['WIP Dashboard', 'production.wip', [], 'chart', 'production.view'],
                ['Hourly Sewing Output', 'production.hourly', [], 'mobile', 'production.view'],
                ['Line Plan', 'line-plans.index', [], 'target', 'production.view'],
                ['Cutting & Bundles', 'cuttings.index', [], 'scissors', 'production.view'],
                ['Finishing & Packing', 'production.entries', [], 'box', 'production.view'],
                ['Cartons', ...$r('cartons'), 'box', 'production.view'],
                ['Operations & SMV', ...$r('operations'), 'tool', 'production.view'],
            ]],
            ['label' => 'Quality', 'icon' => 'check-circle', 'items' => [
                ['Inline / End-line QC', 'qc.index', [], 'check-circle', 'qc.view'],
                ['Final Inspection (AQL)', 'final-inspections.index', [], 'clipboard', 'qc.view'],
                ['Defect Types', ...$r('defect-types'), 'alert', 'qc.view'],
            ]],
            ['label' => 'Commercial', 'icon' => 'ship', 'items' => [
                ['LC & Shipment Status', 'commercial.index', [], 'grid', 'commercial.view'],
                ['Export LC', ...$r('export-lcs'), 'file', 'commercial.view'],
                ['Proforma Invoice', ...$r('proforma-invoices'), 'file', 'commercial.view'],
                ['Commercial Invoice', ...$r('commercial-invoices'), 'file', 'commercial.view'],
                ['Shipment Schedule', ...$r('shipments'), 'ship', 'commercial.view'],
            ]],
            ['label' => 'Accounts', 'icon' => 'calculator', 'items' => [
                ['Vouchers', 'vouchers.index', [], 'file', 'accounts.view'],
                ['Chart of Accounts', ...$r('account-heads'), 'list', 'accounts.view'],
                ['Ledger', 'accounts.ledger', [], 'book', 'accounts.view'],
                ['Trial Balance', 'accounts.trial-balance', [], 'bar', 'accounts.view'],
                ['Order Profit & Loss', 'accounts.order-pl', [], 'chart', 'accounts.view'],
            ]],
            ['label' => 'Compliance', 'icon' => 'shield', 'items' => [
                ['Buyer Audit Pack', 'compliance.index', [], 'shield', 'compliance.view'],
                ['Fire Drills', ...$r('fire-drills'), 'flame', 'compliance.view'],
                ['Trainings', ...$r('trainings'), 'book', 'compliance.view'],
                ['Documents & Licences', ...$r('compliance-documents'), 'file', 'compliance.view'],
            ]],
            ['label' => 'Reports', 'icon' => 'bar', 'items' => [
                ['All Reports', 'reports.index', [], 'bar', 'reports.view'],
            ]],
            ['label' => 'Administration', 'icon' => 'settings', 'items' => [
                ['Settings', 'settings.general', [], 'settings', 'settings.view'],
                ['Appearance', 'settings.appearance', [], 'palette', 'settings.view'],
                ['Users', 'users.index', [], 'user', 'users.view'],
                ['Roles & Permissions', 'roles.index', [], 'key', 'users.view'],
                ['Audit Log', 'audit.index', [], 'history', 'audit.view'],
                ['Login History', 'audit.logins', [], 'lock', 'audit.view'],
                ['System Tools & Backup', 'system.index', [], 'database', 'system.view'],
            ]],
        ];
    }

    /** Groups filtered by the user's permissions. */
    public static function forUser($user): array
    {
        $out = [];
        foreach (static::groups() as $g) {
            $items = array_values(array_filter($g['items'], fn ($i) => $user->hasPermission($i[4]) && \Route::has($i[1])));
            if ($items) {
                $g['items'] = $items;
                $out[] = $g;
            }
        }

        return $out;
    }
}
