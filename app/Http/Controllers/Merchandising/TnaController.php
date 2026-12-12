<?php

namespace App\Http\Controllers\Merchandising;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\MerchandisingService as MS;
use Carbon\Carbon;
use Illuminate\Http\Request;

/** All running orders on one Gantt chart, with delayed and due-soon tasks listed first. */
class TnaController extends Controller
{
    public function index(Request $r)
    {
        $orders = Order::with(['style', 'buyer', 'tnaTasks'])->whereNotIn('status', ['shipped', 'closed', 'cancelled'])
            ->when($r->filled('buyer_id'), fn ($q) => $q->where('buyer_id', $r->buyer_id))->orderBy('shipment_date')->get();
        $from = Carbon::parse($r->input('from', $orders->min('order_date') ?? today()->subMonth()))->startOfWeek();
        $to = Carbon::parse($r->input('to', $orders->max('shipment_date') ?? today()->addMonths(3)))->endOfWeek();
        if ($from->diffInDays($to) > 400) {
            $to = $from->copy()->addDays(400);
        }
        $alerts = MS::delayedTasks()->with('order.style')->orderBy('planned_date')->limit(100)->get();
        $soon = \App\Models\TnaTask::whereNull('actual_date')->whereBetween('planned_date', [today()->toDateString(), today()->addDays((int) setting('tna_alert_days', 3))->toDateString()])
            ->whereHas('order', fn ($q) => $q->whereNotIn('status', ['shipped', 'cancelled', 'closed']))->with('order.style')->orderBy('planned_date')->get();

        return view('merchandising.tna', compact('orders', 'from', 'to', 'alerts', 'soon'));
    }
}
