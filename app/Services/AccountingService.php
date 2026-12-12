<?php

namespace App\Services;

use App\Models\AccountHead;
use App\Models\BonusRun;
use App\Models\CommercialInvoice;
use App\Models\Grn;
use App\Models\PayrollItem;
use App\Models\PayrollRun;
use App\Models\StockIssue;
use App\Models\StockMove;
use App\Models\Voucher;
use App\Models\VoucherLine;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Double-entry posting. Every automatic journal is tied to its source (ref_type / ref_id) and is replaced,
 * not duplicated, if the source is posted again.
 */
class AccountingService
{
    public const TYPES = ['journal' => 'Journal', 'payment' => 'Payment', 'receipt' => 'Receipt', 'contra' => 'Contra'];

    protected const PREFIX = ['journal' => 'JV', 'payment' => 'PV', 'receipt' => 'RV', 'contra' => 'CV'];

    /** System accounts that automatic journals need, with the code and name used if a company has deleted one. */
    protected const SYSTEM = [
        'cash' => ['1100', 'Cash in Hand', 'asset'], 'bank' => ['1200', 'Bank Accounts', 'asset'], 'receivable' => ['1300', 'Accounts Receivable (Buyers)', 'asset'],
        'inventory' => ['1400', 'Inventory - Raw Materials', 'asset'], 'advance' => ['1500', 'Employee Advances', 'asset'],
        'payable' => ['2100', 'Accounts Payable (Suppliers)', 'liability'], 'salary_payable' => ['2200', 'Salary & Wages Payable', 'liability'],
        'tax_payable' => ['2300', 'Tax & Stamp Payable', 'liability'], 'sales' => ['4000', 'Export Sales', 'income'], 'other_income' => ['4100', 'Other Income', 'income'],
        'material_cost' => ['5000', 'Material Cost', 'expense'], 'salary_expense' => ['5100', 'Salary & Wages', 'expense'], 'ot_expense' => ['5110', 'Overtime', 'expense'],
        'bonus_expense' => ['5120', 'Festival Bonus', 'expense'],
    ];

    public static function head(int $cid, string $key): int
    {
        $id = AccountHead::withoutGlobalScopes()->where('company_id', $cid)->where('system_key', $key)->value('id');
        if (! $id) {
            [$code, $name, $type] = self::SYSTEM[$key];
            $id = AccountHead::withoutGlobalScopes()->create(['company_id' => $cid, 'code' => $code, 'name' => $name, 'type' => $type, 'system_key' => $key])->id;
        }

        return $id;
    }

    public static function rate(?string $currency): float
    {
        return match (strtoupper((string) $currency)) {
            'USD' => (float) setting('usd_rate', 122),
            'EUR' => (float) setting('eur_rate', 132),
            default => 1.0,
        };
    }

    public static function nextNo(int $cid, string $type, $date): string
    {
        $base = (self::PREFIX[$type] ?? 'JV').'-'.\Carbon\Carbon::parse($date)->format('ym').'-';
        $last = Voucher::withoutGlobalScopes()->where('company_id', $cid)->where('voucher_no', 'like', $base.'%')->orderByDesc('voucher_no')->value('voucher_no');

        return $base.str_pad((string) ($last ? (int) substr($last, strlen($base)) + 1 : 1), 4, '0', STR_PAD_LEFT);
    }

    /**
     * @param  array  $lines  each: ['account' => system key or head id, 'dr' => x, 'cr' => y, 'order_id' => ?, 'note' => ?]
     */
    public static function post(int $cid, string $type, $date, string $narration, array $lines, ?string $refType = null, ?int $refId = null, ?int $orderId = null, ?int $userId = null): ?Voucher
    {
        $lines = array_values(array_filter(array_map(function ($l) use ($cid) {
            $l['dr'] = round((float) ($l['dr'] ?? 0), 2);
            $l['cr'] = round((float) ($l['cr'] ?? 0), 2);
            $l['head'] = is_numeric($l['account']) ? (int) $l['account'] : self::head($cid, $l['account']);

            return $l;
        }, $lines), fn ($l) => $l['dr'] != 0 || $l['cr'] != 0));
        $dr = round(array_sum(array_column($lines, 'dr')), 2);
        $cr = round(array_sum(array_column($lines, 'cr')), 2);
        if (abs($dr - $cr) > 0.01) {
            throw ValidationException::withMessages(['lines' => __('Debit (:d) and credit (:c) must be equal.', ['d' => n($dr, 2), 'c' => n($cr, 2)])]);
        }

        return DB::transaction(function () use ($cid, $type, $date, $narration, $lines, $refType, $refId, $orderId, $userId, $dr) {
            if ($refType) {
                static::unpost($cid, $refType, $refId);
            }
            if (! $lines) {
                return null;
            }
            $v = Voucher::withoutGlobalScopes()->create(['company_id' => $cid, 'voucher_no' => static::nextNo($cid, $type, $date), 'type' => $type,
                'date' => \Carbon\Carbon::parse($date)->toDateString(), 'narration' => $narration, 'status' => 'posted', 'ref_type' => $refType, 'ref_id' => $refId,
                'order_id' => $orderId, 'total' => $dr, 'created_by' => $userId ?? auth()->id()]);
            foreach ($lines as $l) {
                VoucherLine::create(['voucher_id' => $v->id, 'account_head_id' => $l['head'], 'debit' => $l['dr'], 'credit' => $l['cr'],
                    'order_id' => $l['order_id'] ?? $orderId, 'note' => $l['note'] ?? null]);
            }

            return $v;
        });
    }

    public static function unpost(int $cid, string $refType, ?int $refId): void
    {
        $ids = Voucher::withoutGlobalScopes()->where('company_id', $cid)->where('ref_type', $refType)->where('ref_id', $refId)->pluck('id');
        VoucherLine::whereIn('voucher_id', $ids)->delete();
        Voucher::withoutGlobalScopes()->whereIn('id', $ids)->delete();
    }

    // ------------------------------------------------------------------ automatic journals

    /** Approved payroll: wages and OT expense against salary payable, advances recovered, stamp/tax withheld. */
    public static function postPayroll(PayrollRun $run): ?Voucher
    {
        $t = PayrollItem::where('payroll_run_id', $run->id)->selectRaw('sum(gross_earning) ge, sum(ot_amount) ot, sum(absent_deduction) ab, sum(advance_deduction) adv,
            sum(stamp) st, sum(tax) tx, sum(other_deduction) od, sum(net_pay) net')->first();

        return static::post($run->company_id, 'journal', \Carbon\Carbon::parse($run->month)->endOfMonth(), __('Salary & wages for :m', ['m' => \Carbon\Carbon::parse($run->month)->format('F Y')]), [
            ['account' => 'salary_expense', 'dr' => $t->ge - $t->ot - $t->ab],
            ['account' => 'ot_expense', 'dr' => $t->ot],
            ['account' => 'salary_payable', 'cr' => $t->net],
            ['account' => 'advance', 'cr' => $t->adv, 'note' => 'Advance recovered'],
            ['account' => 'tax_payable', 'cr' => $t->st + $t->tx, 'note' => 'Revenue stamp / tax'],
            ['account' => 'other_income', 'cr' => $t->od, 'note' => 'Other deductions'],
        ], 'payroll', $run->id);
    }

    public static function postBonus(BonusRun $run): ?Voucher
    {
        return static::post($run->company_id, 'journal', $run->festival_date, __('Festival bonus: :t', ['t' => $run->title]), [
            ['account' => 'bonus_expense', 'dr' => $run->items()->sum('amount')],
            ['account' => 'salary_payable', 'cr' => $run->items()->sum('amount')],
        ], 'bonus', $run->id);
    }

    /** Goods received: inventory up, supplier owed. Foreign-currency POs are converted at today's rate setting. */
    public static function postGrn(Grn $grn): ?Voucher
    {
        $rate = static::rate($grn->purchaseOrder?->currency ?? 'BDT');
        $amt = round((float) $grn->total * $rate, 2);

        return static::post($grn->company_id, 'journal', $grn->date, __('Goods received :no', ['no' => $grn->grn_no]).($grn->supplier ? ' — '.$grn->supplier->name : ''), [
            ['account' => 'inventory', 'dr' => $amt],
            ['account' => 'payable', 'cr' => $amt],
        ], 'grn', $grn->id, $grn->order_id);
    }

    /** Weighted average receipt rate of an item (in Taka). */
    public static function avgRate(int $itemId): float
    {
        $r = StockMove::withoutGlobalScopes()->where('item_id', $itemId)->where('qty', '>', 0)->where('rate', '>', 0)->selectRaw('sum(qty * rate) v, sum(qty) q')->first();

        return $r && $r->q > 0 ? round($r->v / $r->q, 4) : 0.0;
    }

    /** Issue to production: material cost charged to the order. Return reverses it. Transfers move nothing in the books. */
    public static function postIssue(StockIssue $doc): ?Voucher
    {
        if ($doc->type === 'transfer') {
            return null;
        }
        $value = round($doc->lines->sum(fn ($l) => $l->qty * static::avgRate($l->item_id)), 2);
        $sign = $doc->type === 'return' ? -1 : 1;

        return static::post($doc->company_id, 'journal', $doc->date, label($doc->type).' '.$doc->issue_no.($doc->department ? ' — '.label($doc->department) : ''), [
            ['account' => $sign > 0 ? 'material_cost' : 'inventory', 'dr' => $value],
            ['account' => $sign > 0 ? 'inventory' : 'material_cost', 'cr' => $value],
        ], 'issue', $doc->id, $doc->order_id);
    }

    /** Commercial invoice: buyer owes the export value, converted to Taka. */
    public static function postInvoice(CommercialInvoice $ci): ?Voucher
    {
        $amt = round((float) $ci->amount * static::rate($ci->currency), 2);

        return static::post($ci->company_id, 'journal', $ci->date, __('Export invoice :no (:c :a)', ['no' => $ci->invoice_no, 'c' => $ci->currency, 'a' => number_format((float) $ci->amount, 2)]), [
            ['account' => 'receivable', 'dr' => $amt],
            ['account' => 'sales', 'cr' => $amt],
        ], 'invoice', $ci->id, $ci->order_id);
    }

    // ------------------------------------------------------------------ reports

    /** Debit and credit totals per account up to a date (and optionally from a date). */
    public static function totals(?string $to = null, ?string $from = null, ?int $orderId = null): Collection
    {
        return VoucherLine::query()->join('vouchers', 'vouchers.id', '=', 'voucher_lines.voucher_id')
            ->where('vouchers.company_id', company_id())->where('vouchers.status', 'posted')
            ->when($to, fn ($q) => $q->whereDate('vouchers.date', '<=', $to))->when($from, fn ($q) => $q->whereDate('vouchers.date', '>=', $from))
            ->when($orderId, fn ($q) => $q->where('voucher_lines.order_id', $orderId))
            ->selectRaw('voucher_lines.account_head_id h, sum(voucher_lines.debit) dr, sum(voucher_lines.credit) cr')->groupBy('voucher_lines.account_head_id')->get()->keyBy('h');
    }

    /** Natural balance: assets and expenses are debit-normal, the rest credit-normal. */
    public static function natural(string $type, float $dr, float $cr): float
    {
        return in_array($type, ['asset', 'expense']) ? $dr - $cr : $cr - $dr;
    }

    /**
     * Order profit and loss. Material and order-tagged expenses come from the books. Labour is the workers'
     * payroll of each production month, cut to the days the lines produced that month and shared by each
     * order's sewn minutes (output x SMV). Revenue is the full order value; the invoiced part is shown beside it.
     */
    public static function orderPl(\App\Models\Order $o): object
    {
        $t = static::totals(null, null, $o->id);
        $heads = AccountHead::whereIn('id', $t->keys())->get()->keyBy('id');
        $sum = fn (string $type) => $t->filter(fn ($x) => ($heads[$x->h]->type ?? null) === $type)->sum(fn ($x) => static::natural($type, (float) $x->dr, (float) $x->cr));
        $invoiced = round($sum('income'), 2);
        $direct = $sum('expense');
        $material = $t->filter(fn ($x) => ($heads[$x->h]->system_key ?? null) === 'material_cost')->sum(fn ($x) => $x->dr - $x->cr);

        $labour = 0.0;
        $smv = (float) $o->style?->smv;
        $months = \App\Models\HourlyOutput::where('order_id', $o->id)->get()->groupBy(fn ($h) => $h->date->format('Y-m-01'));
        foreach ($months as $m => $rows) {
            $start = \Carbon\Carbon::parse($m);
            $all = \App\Models\HourlyOutput::with('order.style')->whereBetween('date', [$m, $start->copy()->endOfMonth()->toDateString()])->get();
            $allMin = $all->sum(fn ($h) => $h->qty * (float) $h->order?->style?->smv);
            $workDays = collect(\Carbon\CarbonPeriod::create($start, $start->copy()->endOfMonth()))->reject(fn ($d) => $d->isFriday())->count();
            $share = $allMin > 0 ? $rows->sum('qty') * $smv / $allMin : 0;
            $labour += static::workerPayroll($m) * min(1, $all->pluck('date')->unique()->count() / max(1, $workDays)) * $share;
        }
        $labour = round($labour, 2);
        $value = round($o->quantity * (float) $o->fob * static::rate($o->currency), 2);
        $revenue = max($value, $invoiced);
        $cost = $direct + $labour;

        return (object) ['order' => $o, 'invoiced' => $invoiced, 'order_value' => $value, 'revenue' => $revenue, 'material' => round($material, 2), 'other' => round($direct - $material, 2),
            'labour' => $labour, 'cost' => round($cost, 2), 'profit' => round($revenue - $cost, 2), 'margin' => $revenue ? round(($revenue - $cost) / $revenue * 100, 1) : 0,
            'costing_margin' => $o->costing ? (float) $o->costing->profit_pct : null, 'estimated' => $invoiced < $value];
    }

    /** Gross pay of workers for a month: the approved payroll, or if that month is not approved yet, the latest processed one. */
    public static function workerPayroll(string $month): float
    {
        static $cache = [];
        if (isset($cache[$month])) {
            return $cache[$month];
        }
        $runs = PayrollRun::whereDate('month', $month)->whereIn('status', ['approved', 'locked'])->pluck('id');
        if ($runs->isEmpty()) {
            foreach ([['approved', 'locked'], ['review']] as $st) {
                $last = PayrollRun::whereIn('status', $st)->max('month');
                if ($last) {
                    $runs = PayrollRun::whereDate('month', \Carbon\Carbon::parse($last)->toDateString())->whereIn('status', $st)->pluck('id');
                    break;
                }
            }
        }

        return $cache[$month] = (float) PayrollItem::whereIn('payroll_run_id', $runs)
            ->whereHas('employee', fn ($q) => $q->where('employee_type', 'worker'))->sum('gross_earning');
    }
}
