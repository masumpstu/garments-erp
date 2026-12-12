<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Models\StockIssue;
use App\Services\InventoryService as Inv;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StockIssueController extends Controller
{
    public const DEPARTMENTS = ['cutting' => 'Cutting', 'sewing' => 'Sewing', 'finishing' => 'Finishing', 'washing' => 'Washing', 'maintenance' => 'Maintenance', 'admin' => 'Admin'];

    public function index(Request $r)
    {
        $rows = StockIssue::with('order')->withCount('lines')->when($r->filled('type'), fn ($q) => $q->where('type', $r->type))->latest('date')->latest('id')->paginate(30)->withQueryString();

        return view('inventory.issues.index', ['rows' => $rows]);
    }

    public function create(Request $r)
    {
        return view('inventory.issues.form', ['row' => new StockIssue(['date' => today(), 'type' => $r->input('type', 'issue'), 'store' => 'fabric', 'department' => 'cutting']),
            'items' => Item::orderBy('name')->get()]);
    }

    public function store(Request $r)
    {
        $d = $r->validate(['date' => 'required|date|before_or_equal:today', 'type' => 'required|in:issue,return,transfer', 'store' => 'required|in:'.implode(',', array_keys(Inv::STORES)),
            'to_store' => 'nullable|required_if:type,transfer|different:store|in:'.implode(',', array_keys(Inv::STORES)), 'order_id' => 'nullable|integer',
            'department' => 'nullable|in:'.implode(',', array_keys(self::DEPARTMENTS)), 'notes' => 'nullable|max:1000',
            'lines' => 'required|array|min:1', 'lines.*.item_id' => 'required|integer', 'lines.*.qty' => 'required|numeric|min:0.01']);
        $doc = DB::transaction(function () use ($d) {
            $prefix = ['issue' => 'ISS', 'return' => 'RTN', 'transfer' => 'TRF'][$d['type']];
            $doc = StockIssue::create(collect($d)->except('lines')->all() + ['issue_no' => Inv::nextNo(StockIssue::class, 'issue_no', $prefix), 'created_by' => auth()->id()]);
            $doc->lines()->createMany($d['lines']);
            Inv::postIssue($doc->load('lines'));

            return $doc;
        });

        return redirect()->route('stock-issues.index')->with('ok', __(':no posted.', ['no' => $doc->issue_no]));
    }

    public function show(StockIssue $stockIssue)
    {
        return view('inventory.issues.show', ['row' => $stockIssue->load('lines.item', 'order')]);
    }
}
