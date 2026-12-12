<?php

namespace App\Http\Controllers\Accounts;

use App\Http\Controllers\Controller;
use App\Models\AccountHead;
use App\Models\Voucher;
use App\Services\AccountingService;
use App\Support\Excel;
use Illuminate\Http\Request;

class VoucherController extends Controller
{
    public function index(Request $r)
    {
        $q = Voucher::with('order')->withCount('lines')
            ->when($r->type, fn ($q, $v) => $q->where('type', $v))
            ->when($r->source === 'manual', fn ($q) => $q->whereNull('ref_type'))
            ->when($r->source === 'auto', fn ($q) => $q->whereNotNull('ref_type'))
            ->when($r->from, fn ($q, $v) => $q->whereDate('date', '>=', $v))->when($r->to, fn ($q, $v) => $q->whereDate('date', '<=', $v))
            ->when($r->q, fn ($q, $v) => $q->where(fn ($q) => $q->where('voucher_no', 'like', "%$v%")->orWhere('narration', 'like', "%$v%")))
            ->orderByDesc('date')->orderByDesc('id');
        if ($r->export === 'xlsx') {
            return Excel::download('vouchers.xlsx', ['No.', 'Date', 'Type', 'Narration', 'Source', 'Order', 'Amount'],
                $q->get()->map(fn ($v) => [$v->voucher_no, $v->date->toDateString(), $v->type, $v->narration, $v->ref_type ?: 'manual', $v->order?->po_no, (float) $v->total]));
        }

        return view('accounts.vouchers.index', ['rows' => $q->paginate(30)->withQueryString()]);
    }

    public function create(Request $r)
    {
        $type = array_key_exists($r->type, AccountingService::TYPES) ? $r->type : 'journal';

        return view('accounts.vouchers.form', ['type' => $type, 'heads' => AccountHead::orderBy('code')->get(['id', 'code', 'name', 'type'])]);
    }

    public function store(Request $r)
    {
        $d = $r->validate([
            'type' => 'required|in:'.implode(',', array_keys(AccountingService::TYPES)),
            'date' => 'required|date', 'narration' => 'required|string|max:500', 'order_id' => 'nullable|integer',
            'lines' => 'required|array|min:2', 'lines.*.account_head_id' => 'required|integer', 'lines.*.debit' => 'nullable|numeric|min:0',
            'lines.*.credit' => 'nullable|numeric|min:0', 'lines.*.note' => 'nullable|string|max:191',
        ]);
        $valid = AccountHead::pluck('id')->all();
        $lines = [];
        foreach ($d['lines'] as $l) {
            abort_unless(in_array((int) $l['account_head_id'], $valid), 422);
            $lines[] = ['account' => (int) $l['account_head_id'], 'dr' => $l['debit'] ?? 0, 'cr' => $l['credit'] ?? 0, 'note' => $l['note'] ?? null];
        }
        if (collect($lines)->filter(fn ($l) => $l['dr'] > 0 && $l['cr'] > 0)->isNotEmpty()) {
            return back()->withInput()->withErrors(['lines' => __('A line may have a debit or a credit, not both.')]);
        }
        $v = AccountingService::post(company_id(), $d['type'], $d['date'], $d['narration'], $lines, null, null, $d['order_id'] ?? null);
        if (! $v) {
            return back()->withInput()->withErrors(['lines' => __('Enter at least one amount.')]);
        }

        return redirect()->route('vouchers.show', $v)->with('ok', __('Voucher :no posted.', ['no' => $v->voucher_no]));
    }

    public function show(Voucher $voucher)
    {
        return view('accounts.vouchers.show', ['v' => $voucher->load("lines.accountHead", "order")]);
    }

    public function destroy(Voucher $voucher)
    {
        abort_if($voucher->ref_type, 422, __('Automatic vouchers change with their source document and cannot be deleted here.'));
        $voucher->lines()->delete();
        $voucher->delete();

        return redirect()->route('vouchers.index')->with('ok', __('Deleted.'));
    }
}
