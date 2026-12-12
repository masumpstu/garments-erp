<?php

namespace App\Http\Controllers;

use App\Services\AlertService;
use App\Services\ComplianceService;
use App\Support\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ComplianceController extends Controller
{
    protected function month(Request $request): Carbon
    {
        $m = $request->input('month');

        return $m && preg_match('/^\d{4}-\d{2}$/', $m) ? Carbon::parse($m.'-01') : today()->startOfMonth();
    }

    public function index(Request $request)
    {
        $month = $this->month($request);
        $pack = ComplianceService::pack($month);
        $alerts = AlertService::forUser()->filter(fn ($a) => in_array($a['key'], ['fire_drill', 'docs_expiring', 'emp_docs', 'ot_flag']));

        return view('compliance.index', $pack + ['alerts' => $alerts]);
    }

    public function pack(Request $request)
    {
        $pack = ComplianceService::pack($this->month($request));

        return Pdf::view('pdf.audit-pack', $pack, 'audit-pack-'.$pack['month']->format('Y-m').'.pdf');
    }
}
