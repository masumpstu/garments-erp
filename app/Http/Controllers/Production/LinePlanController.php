<?php

namespace App\Http\Controllers\Production;

use App\Http\Controllers\Controller;
use App\Models\Line;
use App\Models\LinePlan;
use App\Models\Order;
use App\Services\ProductionService as P;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LinePlanController extends Controller
{
    public function index(Request $r)
    {
        $date = Carbon::parse($r->input('date', today()->toDateString()));
        $lines = Line::with('unit')->orderBy('name')->get();
        $plans = LinePlan::whereDate('date', $date)->get()->keyBy('line_id');
        $orders = P::runningOrders();

        return view('production.line-plans', compact('date', 'lines', 'plans', 'orders'));
    }

    public function save(Request $r)
    {
        $d = $r->validate(['date' => 'required|date', 'plans' => 'array', 'plans.*.order_id' => 'nullable|integer', 'plans.*.operators' => 'nullable|integer|min:0|max:200',
            'plans.*.helpers' => 'nullable|integer|min:0|max:100', 'plans.*.working_hours' => 'nullable|numeric|min:0|max:16', 'plans.*.smv' => 'nullable|numeric|min:0',
            'plans.*.hourly_target' => 'nullable|integer|min:0']);
        $n = 0;
        DB::transaction(function () use ($d, &$n) {
            foreach ($d['plans'] ?? [] as $lineId => $p) {
                LinePlan::where('line_id', $lineId)->whereDate('date', $d['date'])->delete();
                if (empty($p['order_id'])) {
                    continue;
                }
                $smv = (float) ($p['smv'] ?: Order::with('style')->find($p['order_id'])?->style?->smv);
                LinePlan::create(['line_id' => $lineId, 'order_id' => $p['order_id'], 'date' => $d['date'], 'operators' => (int) $p['operators'], 'helpers' => (int) $p['helpers'],
                    'working_hours' => $p['working_hours'] ?: 10, 'smv' => $smv, 'hourly_target' => $p['hourly_target'] ?: P::suggestedTarget((int) $p['operators'], $smv)]);
                $n++;
            }
        });

        return redirect()->route('line-plans.index', ['date' => $d['date']])->with('ok', __(':n line plans saved.', ['n' => n($n)]));
    }

    public function copy(Request $r)
    {
        $date = Carbon::parse($r->input('date'));
        $prev = LinePlan::whereDate('date', '<', $date)->max('date');
        abort_unless($prev, 422, __('No earlier plan to copy.'));
        $n = 0;
        foreach (LinePlan::whereDate('date', $prev)->get() as $p) {
            LinePlan::firstOrCreate(['line_id' => $p->line_id, 'date' => $date->toDateString(), 'order_id' => $p->order_id],
                $p->only('operators', 'helpers', 'working_hours', 'smv', 'hourly_target')) && $n++;
        }

        return redirect()->route('line-plans.index', ['date' => $date->toDateString()])->with('ok', __('Copied :n plans from :d.', ['n' => n($n), 'd' => fdate($prev)]));
    }
}
