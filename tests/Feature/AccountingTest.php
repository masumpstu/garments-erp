<?php

namespace Tests\Feature;

use App\Models\AccountHead;
use App\Models\Buyer;
use App\Models\Carton;
use App\Models\CommercialInvoice;
use App\Models\Employee;
use App\Models\Item;
use App\Models\Order;
use App\Models\PayrollItem;
use App\Models\PayrollRun;
use App\Models\ProformaInvoice;
use App\Models\Style;
use App\Models\Supplier;
use App\Models\Voucher;
use App\Models\VoucherLine;
use App\Services\AccountingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AccountingTest extends TestCase
{
    use RefreshDatabase;

    protected Order $order;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpCompany();
        $this->actingAs($this->admin);
        $buyer = Buyer::create(['name' => 'B', 'country' => 'Germany']);
        $style = Style::create(['buyer_id' => $buyer->id, 'style_no' => 'S1', 'smv' => 12]);
        $this->order = Order::create(['style_id' => $style->id, 'buyer_id' => $buyer->id, 'po_no' => 'PO-9', 'order_date' => today()->subMonth()->toDateString(),
            'shipment_date' => today()->addMonth()->toDateString(), 'quantity' => 1000, 'fob' => 3, 'currency' => 'USD', 'status' => 'confirmed']);
    }

    protected function bal(string $key): array
    {
        $id = AccountHead::where('system_key', $key)->value('id');

        return [(float) VoucherLine::where('account_head_id', $id)->sum('debit'), (float) VoucherLine::where('account_head_id', $id)->sum('credit')];
    }

    public function test_post_is_balanced_and_replaces_its_own_source(): void
    {
        $cid = $this->company->id;
        try {
            AccountingService::post($cid, 'journal', today(), 'x', [['account' => 'cash', 'dr' => 100], ['account' => 'bank', 'cr' => 90]]);
            $this->fail('Unbalanced voucher was accepted');
        } catch (ValidationException) {
        }
        $this->assertSame(0, Voucher::count());

        AccountingService::post($cid, 'journal', today(), 'a', [['account' => 'cash', 'dr' => 100], ['account' => 'bank', 'cr' => 100]], 'test', 7);
        AccountingService::post($cid, 'journal', today(), 'b', [['account' => 'cash', 'dr' => 250], ['account' => 'bank', 'cr' => 250]], 'test', 7);
        $this->assertSame(1, Voucher::count());
        $this->assertEquals(250, (float) Voucher::first()->total);
        $this->assertMatchesRegularExpression('/^JV-\d{4}-0001$/', Voucher::first()->voucher_no);
    }

    public function test_grn_and_issue_post_inventory_journals(): void
    {
        $item = Item::create(['category' => 'fabric', 'name' => 'Jersey', 'uom' => 'kg']);
        $sup = Supplier::create(['name' => 'S', 'type' => 'fabric']);
        $this->post(route('grns.store'), ['date' => today()->toDateString(), 'store' => 'fabric', 'supplier_id' => $sup->id, 'order_id' => $this->order->id,
            'lines' => [['item_id' => $item->id, 'qty' => 100, 'rate' => 400]]])->assertRedirect();
        $this->assertSame([40000.0, 0.0], $this->bal('inventory'));
        $this->assertSame([0.0, 40000.0], $this->bal('payable'));

        $this->post(route('stock-issues.store'), ['date' => today()->toDateString(), 'type' => 'issue', 'store' => 'fabric', 'department' => 'cutting', 'order_id' => $this->order->id,
            'lines' => [['item_id' => $item->id, 'qty' => 30]]])->assertRedirect();
        $this->assertSame([12000.0, 0.0], $this->bal('material_cost'));
        $this->assertSame([40000.0, 12000.0], $this->bal('inventory'));
        $mat = AccountHead::where('system_key', 'material_cost')->value('id');
        $this->assertEquals($this->order->id, VoucherLine::where('account_head_id', $mat)->value('order_id'));
    }

    public function test_payroll_journal_splits_wages_ot_and_deductions(): void
    {
        $e = Employee::create(['company_id' => $this->company->id, 'employee_code' => '00001', 'name' => 'W', 'gender' => 'female', 'dob' => '1998-01-01',
            'joining_date' => '2025-01-01', 'status' => 'active', 'employee_type' => 'worker', 'salary_type' => 'monthly']);
        $run = PayrollRun::create(['month' => today()->startOfMonth()->toDateString(), 'status' => 'approved']);
        PayrollItem::create(['payroll_run_id' => $run->id, 'employee_id' => $e->id, 'gross_earning' => 25000, 'ot_amount' => 3000, 'absent_deduction' => 700,
            'advance_deduction' => 1000, 'stamp' => 10, 'tax' => 0, 'other_deduction' => 90, 'total_deduction' => 1800, 'net_pay' => 23200]);
        $v = AccountingService::postPayroll($run);
        $lines = $v->lines()->with('accountHead')->get()->mapWithKeys(fn ($l) => [$l->accountHead->system_key => [(float) $l->debit, (float) $l->credit]]);
        $this->assertSame([21300.0, 0.0], $lines['salary_expense']);   // 25000 - 3000 OT - 700 absent
        $this->assertSame([3000.0, 0.0], $lines['ot_expense']);
        $this->assertSame([0.0, 23200.0], $lines['salary_payable']);
        $this->assertSame([0.0, 1000.0], $lines['advance']);
        $this->assertSame([0.0, 10.0], $lines['tax_payable']);
        $this->assertEquals($v->lines->sum('debit'), $v->lines->sum('credit'));
    }

    public function test_commercial_invoice_amount_and_receivable(): void
    {
        $pi = ProformaInvoice::create(['buyer_id' => $this->order->buyer_id, 'order_id' => $this->order->id, 'pi_no' => 'PI-1', 'date' => today()->toDateString(), 'quantity' => 1000, 'unit_price' => 3.25, 'currency' => 'USD']);
        $this->assertEquals(3250, (float) $pi->amount);

        $ci = CommercialInvoice::create(['buyer_id' => $this->order->buyer_id, 'order_id' => $this->order->id, 'invoice_no' => 'CI-1', 'date' => today()->toDateString(),
            'quantity' => 400, 'unit_price' => 3, 'currency' => 'USD', 'cartons' => 20]);
        $this->assertEquals(1200, (float) $ci->amount);
        $rate = (float) setting('usd_rate', 122);
        $this->assertSame([1200 * $rate, 0.0], $this->bal('receivable'));
        $this->assertSame([0.0, 1200 * $rate], $this->bal('sales'));

        $ci->update(['quantity' => 500]);   // editing replaces the journal
        $this->assertSame([1500 * $rate, 0.0], $this->bal('receivable'));
        $this->assertSame(1, Voucher::where('ref_type', 'invoice')->count());

        Carton::create(['order_id' => $this->order->id, 'carton_from' => 1, 'carton_to' => 20, 'color' => 'Navy', 'size_ratio' => 'S×10 M×15', 'pcs_per_carton' => 25, 'net_weight' => 5, 'gross_weight' => 6, 'cbm' => 0.07]);
        foreach ([route('commercial.pi', $pi), route('commercial.invoice', $ci), route('commercial.packing', $ci), route('commercial.index')] as $url) {
            $this->get($url)->assertOk();
        }
        $pl = AccountingService::orderPl($this->order->fresh(['style', 'costing']));
        $this->assertEquals(1500 * $rate, $pl->invoiced);
        $this->assertEquals(3000 * $rate, $pl->revenue);

        $ci->delete();
        $this->assertSame(0, Voucher::where('ref_type', 'invoice')->count());
    }

    public function test_manual_voucher_and_reports(): void
    {
        $bank = AccountHead::where('system_key', 'bank')->value('id');
        $util = AccountHead::where('code', '5200')->value('id');
        $this->post(route('vouchers.store'), ['type' => 'payment', 'date' => today()->toDateString(), 'narration' => 'Bill',
            'lines' => [['account_head_id' => $util, 'debit' => 500], ['account_head_id' => $bank, 'credit' => 400]]])->assertSessionHasErrors('lines');
        $this->post(route('vouchers.store'), ['type' => 'payment', 'date' => today()->toDateString(), 'narration' => 'Bill',
            'lines' => [['account_head_id' => $util, 'debit' => 500], ['account_head_id' => $bank, 'credit' => 500]]])->assertRedirect();
        $v = Voucher::firstOrFail();
        $this->assertMatchesRegularExpression('/^PV-/', $v->voucher_no);

        $this->get(route('accounts.ledger', ['account' => $bank]))->assertOk()->assertSee('Bill');
        $this->get(route('accounts.trial-balance'))->assertOk();
        $this->get(route('accounts.trial-balance', ['export' => 'pdf']))->assertOk();
        $this->get(route('accounts.order-pl'))->assertOk()->assertSee('PO-9');
        $this->get(route('vouchers.index'))->assertOk();
        $this->get(route('vouchers.show', $v))->assertOk();

        $this->delete(route('vouchers.destroy', $v))->assertRedirect();
        $this->assertSame(0, Voucher::count());
    }
}
