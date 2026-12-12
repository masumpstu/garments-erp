<?php

namespace App\Http\Controllers\Payroll;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\Operation;
use App\Models\PieceWork;
use App\Support\Excel;
use Carbon\Carbon;
use Illuminate\Http\Request;

/** Piece-rate production entries. Each entry = qty × operation rate; payroll sums them and tops up to minimum wage. */
class PieceWorkController extends Controller
{
    public function index(Request $r)
    {
        $from = Carbon::parse($r->input('from', today()->startOfMonth()));
        $to = Carbon::parse($r->input('to', today()));
        $q = PieceWork::with('employee.line', 'operation', 'order')->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->when($r->filled('line_id'), fn ($q) => $q->whereHas('employee', fn ($e) => $e->where('line_id', $r->line_id)))
            ->when($r->filled('employee_id'), fn ($q) => $q->where('employee_id', $r->employee_id))
            ->orderByDesc('date')->orderBy('employee_id');
        if ($r->input('export') === 'xlsx') {
            return Excel::download('piece-work.xlsx', ['Date', 'ID', 'Name', 'Line', 'Order', 'Operation', 'Qty', 'Rate', 'Amount'],
                $q->get()->map(fn ($p) => [$p->date->toDateString(), $p->employee?->employee_code, $p->employee?->name, $p->employee?->line?->name, $p->order?->order_no, $p->operation?->name, $p->qty, $p->rate, $p->amount])->all());
        }
        $sum = (clone $q)->reorder()->selectRaw('sum(qty) q, sum(amount) a')->first();
        $line = $r->input('line_id');
        $workers = $line ? Employee::where('line_id', $line)->where('salary_type', 'piece')->where('status', '!=', 'separated')->orderBy('employee_code')->get() : collect();

        return view('payroll.piece-works', ['rows' => $q->paginate(50)->withQueryString(), 'sum' => $sum, 'from' => $from, 'to' => $to, 'workers' => $workers,
            'operations' => Operation::orderBy('name')->get()]);
    }

    /** Grid entry: one date, one operation (or per row), many workers. */
    public function store(Request $r)
    {
        $d = $r->validate([
            'date' => 'required|date|before_or_equal:today', 'order_id' => 'nullable|integer',
            'rows' => 'required|array', 'rows.*.employee_id' => 'required|integer', 'rows.*.operation_id' => 'nullable|integer', 'rows.*.qty' => 'nullable|integer|min:0|max:100000',
        ]);
        $saved = 0;
        foreach ($d['rows'] as $row) {
            if (empty($row['qty']) || empty($row['operation_id'])) {
                continue;
            }
            $op = Operation::find($row['operation_id']);
            $emp = Employee::find($row['employee_id']);
            if (! $op || ! $emp) {
                continue;
            }
            PieceWork::create(['employee_id' => $emp->id, 'date' => $d['date'], 'order_id' => $d['order_id'] ?? null, 'operation_id' => $op->id,
                'qty' => (int) $row['qty'], 'rate' => $op->rate, 'amount' => round($row['qty'] * $op->rate, 2), 'entered_by' => auth()->id()]);
            $saved++;
        }

        return back()->with('ok', __(':n entries saved.', ['n' => n($saved)]));
    }

    public function import(Request $r)
    {
        $r->validate(['file' => 'required|file|mimes:xlsx,csv,txt|max:5120']);
        $rows = Excel::read($r->file('file')->getRealPath(), $r->file('file')->getClientOriginalExtension());
        $emps = Employee::pluck('id', 'employee_code');
        $ops = Operation::get()->keyBy(fn ($o) => mb_strtolower(trim($o->name)));
        $opsById = Operation::get()->keyBy('id');
        $saved = 0;
        $errors = [];
        foreach ($rows as $i => $row) {
            $empId = $emps[(string) ($row['employee_code'] ?? $row['id'] ?? '')] ?? null;
            $opKey = $row['operation'] ?? $row['operation_id'] ?? '';
            $op = is_numeric($opKey) ? ($opsById[(int) $opKey] ?? null) : ($ops[mb_strtolower(trim((string) $opKey))] ?? null);
            $qty = (int) ($row['qty'] ?? 0);
            $date = $row['date'] ?? null;
            if (is_numeric($date)) {
                $date = Carbon::create(1899, 12, 30)->addDays((int) $date)->toDateString();
            }
            if (! $empId || ! $op || $qty <= 0 || ! $date) {
                $errors[] = __('Row :r skipped', ['r' => $i + 2]);

                continue;
            }
            PieceWork::create(['employee_id' => $empId, 'date' => Carbon::parse($date)->toDateString(), 'operation_id' => $op->id, 'qty' => $qty, 'rate' => $op->rate,
                'amount' => round($qty * $op->rate, 2), 'entered_by' => auth()->id()]);
            $saved++;
        }

        return back()->with('ok', __(':n entries saved.', ['n' => n($saved)]).($errors ? ' '.implode(', ', array_slice($errors, 0, 10)) : ''));
    }

    public function template()
    {
        return Excel::download('piece-work-template.xlsx', ['employee_code', 'date', 'operation', 'qty'], [['00001', today()->toDateString(), 'Side seam', 120]]);
    }

    public function destroy(PieceWork $pieceWork)
    {
        $locked = \App\Models\PayrollRun::where('status', 'locked')->whereDate('month', $pieceWork->date->copy()->startOfMonth())->exists();
        abort_if($locked, 422, __('This month is locked.'));
        $pieceWork->delete();

        return back()->with('ok', __('Deleted.'));
    }
}
