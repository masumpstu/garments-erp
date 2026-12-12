<?php

namespace App\Http\Controllers\Accounts;

use App\Http\Controllers\Controller;
use App\Models\AccountHead;
use App\Models\Order;
use App\Models\VoucherLine;
use App\Services\AccountingService;
use App\Support\Excel;
use App\Support\Pdf;
use Illuminate\Http\Request;

class AccountReportController extends Controller
{
    /** Account ledger with opening balance, running balance and closing balance. */
    public function ledger(Request $r)
    {
        $heads = AccountHead::orderBy('code')->get();
        $head = $heads->firstWhere('id', (int) $r->account) ?? $heads->firstWhere('system_key', 'cash') ?? $heads->first();
        $from = $r->from ?: now()->startOfMonth()->toDateString();
        $to = $r->to ?: now()->toDateString();
        $opening = 0.0;
        $rows = collect();
        if ($head) {
            $before = AccountingService::totals(\Carbon\Carbon::parse($from)->subDay()->toDateString())->get($head->id);
            $opening = $before ? AccountingService::natural($head->type, (float) $before->dr, (float) $before->cr) : 0.0;
            $bal = $opening;
            $rows = VoucherLine::query()->join('vouchers', 'vouchers.id', '=', 'voucher_lines.voucher_id')
                ->where('vouchers.company_id', company_id())->where('voucher_lines.account_head_id', $head->id)
                ->whereDate('vouchers.date', '>=', $from)->whereDate('vouchers.date', '<=', $to)
                ->orderBy('vouchers.date')->orderBy('vouchers.id')
                ->get(['vouchers.id as vid', 'vouchers.voucher_no', 'vouchers.date', 'vouchers.narration', 'voucher_lines.debit', 'voucher_lines.credit', 'voucher_lines.note'])
                ->map(function ($l) use (&$bal, $head) {
                    $bal += AccountingService::natural($head->type, (float) $l->debit, (float) $l->credit);
                    $l->balance = round($bal, 2);

                    return $l;
                });
        }
        $closing = $rows->last()->balance ?? $opening;
        if ($r->export === 'xlsx') {
            return Excel::download('ledger-'.$head?->code.'.xlsx', ['Date', 'Voucher', 'Narration', 'Debit', 'Credit', 'Balance'],
                collect([['', '', 'Opening balance', '', '', $opening]])->concat($rows->map(fn ($l) => [substr($l->date, 0, 10), $l->voucher_no, $l->narration, (float) $l->debit, (float) $l->credit, $l->balance])));
        }

        return view('accounts.ledger', compact('heads', 'head', 'from', 'to', 'opening', 'rows', 'closing'));
    }

    public function trialBalance(Request $r)
    {
        $to = $r->to ?: now()->toDateString();
        $t = AccountingService::totals($to);
        $rows = AccountHead::orderBy('code')->get()->map(function ($h) use ($t) {
            $x = $t->get($h->id);
            $net = $x ? (float) $x->dr - (float) $x->cr : 0;
            $h->dr = $net > 0 ? round($net, 2) : 0;
            $h->cr = $net < 0 ? round(-$net, 2) : 0;

            return $h;
        })->filter(fn ($h) => $h->dr || $h->cr || $r->boolean('all'))->values();
        $income = $rows->where('type', 'income')->sum(fn ($h) => $h->cr - $h->dr);
        $expense = $rows->where('type', 'expense')->sum(fn ($h) => $h->dr - $h->cr);
        $data = ['rows' => $rows, 'to' => $to, 'dr' => $rows->sum('dr'), 'cr' => $rows->sum('cr'), 'income' => $income, 'expense' => $expense];
        if ($r->export === 'xlsx') {
            return Excel::download('trial-balance-'.$to.'.xlsx', ['Code', 'Account', 'Type', 'Debit', 'Credit'], $rows->map(fn ($h) => [$h->code, $h->name, $h->type, $h->dr, $h->cr]));
        }
        if ($r->export === 'pdf') {
            return Pdf::view('pdf.trial-balance', $data, 'trial-balance-'.$to);
        }

        return view('accounts.trial-balance', $data);
    }

    /** Order-wise profit and loss. */
    public function orderPl(Request $r)
    {
        $orders = Order::with('style', 'buyer', 'costing')->when($r->status, fn ($q, $v) => $q->where('status', $v))
            ->orderBy('shipment_date')->get();
        $rows = $orders->map(fn ($o) => AccountingService::orderPl($o));
        if ($r->export === 'xlsx') {
            return Excel::download('order-pl.xlsx', ['Order', 'Style', 'Buyer', 'Qty', 'Revenue (Tk)', 'Estimated', 'Material', 'Labour', 'Other', 'Total cost', 'Profit', 'Margin %', 'Costing margin %'],
                $rows->map(fn ($x) => [$x->order->po_no, $x->order->style?->style_no, $x->order->buyer?->name, $x->order->quantity, $x->revenue, $x->estimated ? 'yes' : 'no', $x->material, $x->labour, $x->other, $x->cost, $x->profit, $x->margin, $x->costing_margin]));
        }

        return view('accounts.order-pl', ['rows' => $rows]);
    }
}
