<?php

namespace App\Services;

use App\Models\AttendanceDay;
use App\Models\CommercialInvoice;
use App\Models\ComplianceDocument;
use App\Models\EmployeeDocument;
use App\Models\ExportLc;
use App\Models\LeaveApplication;
use App\Models\PayrollRun;
use App\Models\Requisition;
use App\Models\Shipment;
use App\Models\TnaTask;
use Illuminate\Support\Collection;

/**
 * Things that need someone's attention today. Each alert carries the permission needed to see it,
 * so the bell and the dashboard show each role only its own work.
 */
class AlertService
{
    /** @return Collection<int, array{key:string, level:string, perm:string, title:string, detail:string, url:?string, count:int}> */
    public static function all(): Collection
    {
        $today = now()->startOfDay();
        $tnaDays = (int) setting('tna_alert_days', 3);
        $docDays = (int) setting('doc_expiry_alert_days', 30);
        $a = collect();
        $add = function (string $key, string $level, string $perm, string $title, string $detail, ?string $url, int $count) use ($a) {
            if ($count > 0) {
                $a->push(compact('key', 'level', 'perm', 'title', 'detail', 'url', 'count'));
            }
        };

        // merchandising: TNA
        $late = TnaTask::with('order')->whereNull('actual_date')->whereDate('planned_date', '<', $today)->whereHas('order', fn ($q) => $q->whereNotIn('status', ['shipped', 'cancelled', 'closed']))->get();
        $add('tna_late', 'danger', 'merchandising.view', __('TNA tasks overdue'), $late->take(3)->map(fn ($t) => ($t->order?->po_no).': '.$t->task)->implode(' · '), route('tna.index'), $late->count());
        $soon = TnaTask::whereNull('actual_date')->whereBetween('planned_date', [$today->toDateString(), $today->copy()->addDays($tnaDays)->toDateString()])->count();
        $add('tna_soon', 'warning', 'merchandising.view', __('TNA tasks due in :n days', ['n' => n($tnaDays)]), '', route('tna.index'), $soon);

        // stores
        $low = InventoryService::lowStock();
        $add('low_stock', 'warning', 'inventory.view', __('Items at or below re-order level'), $low->take(4)->pluck('name')->implode(', '), route('stock.index', ['low' => 1]), $low->count());
        $add('req_pending', 'info', 'procurement.approve', __('Requisitions waiting for approval'), '', route('requisitions.index', ['status' => 'pending']), Requisition::where('status', 'pending')->count());

        // HR and payroll
        $add('leave_pending', 'info', 'leave.approve', __('Leave applications waiting'), '', route('leaves.index', ['status' => 'pending']), LeaveApplication::where('status', 'pending')->count());
        $flag = AttendanceDay::where('ot_flag', true)->whereDate('date', '>=', $today->copy()->subDays(7))->distinct()->count('employee_id');
        $add('ot_flag', 'danger', 'attendance.view', __('Workers with OT red flags in the last 7 days'), __('Over the daily or weekly limit, or OT without approval.'), route('attendance.report', ['type' => 'ot', 'flagged' => 1]), $flag);
        $add('payroll_review', 'info', 'payroll.approve', __('Payroll waiting for approval'), '', route('payroll.index'), PayrollRun::where('status', 'review')->count());
        $empDocs = EmployeeDocument::whereNotNull('expiry_date')->whereDate('expiry_date', '<=', $today->copy()->addDays($docDays))->count();
        $add('emp_docs', 'warning', 'employees.view', __('Employee documents expiring or expired'), '', route('employees.index'), $empDocs);

        // compliance
        $docs = ComplianceDocument::whereNotNull('expiry_date')->get()->filter(fn ($d) => $d->expiry_date->lte($today->copy()->addDays($d->alert_days ?: $docDays)));
        $add('docs_expiring', $docs->contains(fn ($d) => $d->expiry_date->lt($today)) ? 'danger' : 'warning', 'compliance.view', __('Licences and certificates expiring'),
            $docs->sortBy('expiry_date')->take(3)->map(fn ($d) => $d->title.' ('.fdate($d->expiry_date).')')->implode(' · '), route('res.index', 'compliance-documents'), $docs->count());
        $lastDrill = \App\Models\FireDrill::max('date');
        $drillGap = (int) setting('fire_drill_interval_days', 90);
        $add('fire_drill', 'warning', 'compliance.view', __('No fire drill in the last :n days', ['n' => n($drillGap)]), $lastDrill ? __('Last drill: :d', ['d' => fdate($lastDrill)]) : __('No drill recorded yet.'),
            route('res.index', 'fire-drills'), (! $lastDrill || \Carbon\Carbon::parse($lastDrill)->lt($today->copy()->subDays($drillGap))) ? 1 : 0);

        // commercial
        $lcs = ExportLc::whereNotIn('status', ['closed', 'realized'])->whereNotNull('expiry_date')->whereDate('expiry_date', '<=', $today->copy()->addDays(15))->get()
            ->filter(fn ($lc) => (float) $lc->value - (float) CommercialInvoice::where('export_lc_id', $lc->id)->sum('amount') > 0.01);
        $add('lc_expiry', 'warning', 'commercial.view', __('Export LCs expiring within 15 days with value left'), $lcs->pluck('lc_no')->implode(', '), route('commercial.index'), $lcs->count());
        $ship = Shipment::whereNull('ex_factory_date')->whereDate('planned_date', '<', $today)->count();
        $add('ship_late', 'danger', 'commercial.view', __('Shipments past their planned ex-factory date'), '', route('commercial.index'), $ship);

        return $a->sortBy(fn ($x) => ['danger' => 0, 'warning' => 1, 'info' => 2][$x['level']])->values();
    }

    /** Alerts the signed-in user may see, cached for a few minutes per company and role. */
    public static function forUser(): Collection
    {
        $u = auth()->user();
        if (! $u) {
            return collect();
        }
        $all = cache()->remember('alerts:'.company_id().':'.app()->getLocale(), 300, fn () => static::all()->all());

        return collect($all)->filter(fn ($x) => $u->hasPermission($x['perm']))->values();
    }
}
