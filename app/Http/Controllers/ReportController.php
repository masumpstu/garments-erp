<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Attendance\ReportController as AttendanceReports;
use App\Http\Controllers\Payroll\PayrollReportController as PayrollReports;

/** One page that links every report the user's role can open, grouped by department. */
class ReportController extends Controller
{
    public function index()
    {
        $groups = [
            [__('HR'), 'users', [
                ['employees.view', __('Employee list (Excel export)'), route('employees.index')],
                ['employees.view', __('ID cards'), route('employees.id-cards')],
                ['organogram.view', __('Organogram'), route('organogram')],
                ['leave.view', __('Leave balances'), route('leaves.balances')],
                ['separation.view', __('Separations and final settlement'), route('separations.index')],
            ]],
            [__('Attendance'), 'clock', array_merge(
                collect(AttendanceReports::TYPES)->map(fn ($t, $k) => ['attendance.view', __($t[0]), route('attendance.report', $k)])->values()->all(),
                [['attendance.view', __('Job card'), route('attendance.job-card')], ['attendance.view', __('OT approvals'), route('ot-approvals.index')]]
            )],
            [__('Payroll'), 'wallet', array_merge(
                collect(PayrollReports::TYPES)->map(fn ($t, $k) => ['payroll.view', __($t), route('payroll.report', $k)])->values()->all(),
                [['payroll.view', __('Payroll runs, payslips and bank advice'), route('payroll.index')], ['payroll.view', __('Festival bonus'), route('bonus.index')], ['payroll.view', __('Increments'), route('increments.index')]]
            )],
            [__('Merchandising'), 'shirt', [
                ['merchandising.view', __('Orders'), route('orders.index')],
                ['merchandising.view', __('TNA and Gantt'), route('tna.index')],
            ]],
            [__('Store & Procurement'), 'box', [
                ['inventory.view', __('Stock by order'), route('stock.index')],
                ['procurement.view', __('Purchase orders'), route('purchase-orders.index')],
                ['inventory.view', __('Goods received'), route('grns.index')],
                ['inventory.view', __('Issues, returns and transfers'), route('stock-issues.index')],
            ]],
            [__('Production & QC'), 'factory', [
                ['production.view', __('WIP by order'), route('production.wip')],
                ['production.view', __('Hourly output and efficiency'), route('production.hourly')],
                ['production.view', __('Line plans'), route('line-plans.index')],
                ['production.view', __('Cutting and bundles'), route('cuttings.index')],
                ['qc.view', __('QC and DHU'), route('qc.index')],
                ['qc.view', __('Final inspections (AQL)'), route('final-inspections.index')],
            ]],
            [__('Commercial & Accounts'), 'calculator', [
                ['commercial.view', __('LC & Shipment Status'), route('commercial.index')],
                ['accounts.view', __('Vouchers'), route('vouchers.index')],
                ['accounts.view', __('Ledger'), route('accounts.ledger')],
                ['accounts.view', __('Trial Balance'), route('accounts.trial-balance')],
                ['accounts.view', __('Order-wise profit and loss'), route('accounts.order-pl')],
            ]],
            [__('Compliance'), 'shield', [
                ['compliance.view', __('Buyer Audit Pack'), route('compliance.index')],
                ['compliance.view', __('Audit pack PDF for this month'), route('compliance.pack')],
                ['audit.view', __('Audit log'), route('audit.index')],
                ['audit.view', __('Login history'), route('audit.logins')],
            ]],
        ];
        $groups = collect($groups)->map(fn ($g) => [$g[0], $g[1], collect($g[2])->filter(fn ($i) => can($i[0]))->values()])->filter(fn ($g) => $g[2]->isNotEmpty())->values();

        return view('reports.index', compact('groups'));
    }
}
