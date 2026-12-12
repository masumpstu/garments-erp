<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private function base(Blueprint $t): void
    {
        $t->id();
        $t->unsignedBigInteger('company_id')->index();
    }

    public function up(): void
    {
        // ---------- Merchandising ----------
        foreach (['buyers', 'seasons', 'agents'] as $name) {
            Schema::create($name, function (Blueprint $t) use ($name) {
                $this->base($t);
                $t->string('name');
                $t->string('code', 30)->nullable();
                $t->string('country')->nullable();
                $t->string('contact_person')->nullable();
                $t->string('email')->nullable();
                $t->string('phone')->nullable();
                if ($name === 'agents') {
                    $t->decimal('commission_pct', 6, 2)->default(0);
                }
                if ($name === 'seasons') {
                    $t->unsignedSmallInteger('year')->nullable();
                }
                $t->timestamps();
            });
        }
        Schema::create('brands', function (Blueprint $t) {
            $this->base($t);
            $t->unsignedBigInteger('buyer_id')->nullable();
            $t->string('name');
            $t->timestamps();
        });
        Schema::create('styles', function (Blueprint $t) {
            $this->base($t);
            $t->unsignedBigInteger('buyer_id')->nullable();
            $t->unsignedBigInteger('brand_id')->nullable();
            $t->unsignedBigInteger('season_id')->nullable();
            $t->unsignedBigInteger('agent_id')->nullable();
            $t->string('style_no');
            $t->string('description')->nullable();
            $t->string('product_type')->nullable();
            $t->string('fabric_details')->nullable();
            $t->decimal('smv', 8, 2)->default(0);
            $t->string('image')->nullable();
            $t->timestamps();
        });
        Schema::create('orders', function (Blueprint $t) {
            $this->base($t);
            $t->unsignedBigInteger('style_id')->index();
            $t->unsignedBigInteger('buyer_id')->nullable()->index();
            $t->string('po_no');
            $t->date('order_date');
            $t->unsignedInteger('quantity')->default(0);
            $t->decimal('fob', 10, 4)->default(0);
            $t->string('currency', 5)->default('USD');
            $t->date('shipment_date');
            $t->string('status', 20)->default('confirmed');
            $t->unsignedBigInteger('tna_template_id')->nullable();
            $t->text('remarks')->nullable();
            $t->timestamps();
        });
        Schema::create('order_breakdowns', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('order_id')->index();
            $t->string('color');
            $t->string('size', 20);
            $t->unsignedInteger('quantity')->default(0);
        });
        Schema::create('costings', function (Blueprint $t) {
            $this->base($t);
            $t->unsignedBigInteger('order_id')->unique();
            $t->json('fabrics')->nullable();
            $t->json('trims')->nullable();
            $t->decimal('cm_per_dozen', 12, 4)->default(0);
            $t->decimal('wash_per_dozen', 12, 4)->default(0);
            $t->decimal('print_per_dozen', 12, 4)->default(0);
            $t->decimal('embroidery_per_dozen', 12, 4)->default(0);
            $t->decimal('others_per_dozen', 12, 4)->default(0);
            $t->decimal('commercial_pct', 6, 2)->default(0);
            $t->decimal('commission_pct', 6, 2)->default(0);
            $t->decimal('total_cost_per_dozen', 12, 4)->default(0);
            $t->decimal('fob_per_dozen', 12, 4)->default(0);
            $t->decimal('profit_per_dozen', 12, 4)->default(0);
            $t->decimal('profit_pct', 8, 2)->default(0);
            $t->string('status', 20)->default('draft');
            $t->unsignedBigInteger('approved_by')->nullable();
            $t->timestamps();
        });
        Schema::create('bom_items', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('order_id')->index();
            $t->unsignedBigInteger('item_id')->nullable();
            $t->string('category', 20);
            $t->string('description');
            $t->string('uom', 15);
            $t->decimal('consumption_per_dozen', 12, 4)->default(0);
            $t->decimal('wastage_pct', 6, 2)->default(0);
            $t->decimal('required_qty', 14, 2)->default(0);
            $t->decimal('rate', 12, 4)->default(0);
            $t->timestamps();
        });
        Schema::create('tna_templates', function (Blueprint $t) {
            $this->base($t);
            $t->string('name');
            $t->json('tasks');
            $t->timestamps();
        });
        Schema::create('tna_tasks', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('order_id')->index();
            $t->unsignedInteger('sort')->default(0);
            $t->string('task');
            $t->string('responsible')->nullable();
            $t->date('planned_start')->nullable();
            $t->date('planned_date');
            $t->date('actual_date')->nullable();
            $t->string('status', 15)->default('pending');
            $t->string('remarks')->nullable();
            $t->timestamps();
        });
        Schema::create('samples', function (Blueprint $t) {
            $this->base($t);
            $t->unsignedBigInteger('style_id')->nullable();
            $t->unsignedBigInteger('order_id')->nullable();
            $t->string('type', 20);
            $t->date('sent_date')->nullable();
            $t->date('feedback_date')->nullable();
            $t->string('status', 20)->default('in_progress');
            $t->text('comments')->nullable();
            $t->timestamps();
        });

        // ---------- Procurement & inventory ----------
        Schema::create('suppliers', function (Blueprint $t) {
            $this->base($t);
            $t->string('name');
            $t->string('code', 30)->nullable();
            $t->string('type', 20)->nullable();
            $t->string('contact_person')->nullable();
            $t->string('phone')->nullable();
            $t->string('email')->nullable();
            $t->text('address')->nullable();
            $t->timestamps();
        });
        Schema::create('items', function (Blueprint $t) {
            $this->base($t);
            $t->string('category', 20); // fabric, trims, general
            $t->string('name');
            $t->string('code', 40)->nullable();
            $t->string('uom', 15)->default('pcs');
            $t->decimal('reorder_level', 14, 2)->default(0);
            $t->timestamps();
        });
        Schema::create('requisitions', function (Blueprint $t) {
            $this->base($t);
            $t->string('req_no')->nullable();
            $t->date('date');
            $t->unsignedBigInteger('order_id')->nullable();
            $t->string('department')->nullable();
            $t->string('status', 20)->default('pending');
            $t->unsignedBigInteger('requested_by')->nullable();
            $t->unsignedBigInteger('approved_by')->nullable();
            $t->text('notes')->nullable();
            $t->timestamps();
        });
        Schema::create('requisition_lines', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('requisition_id')->index();
            $t->unsignedBigInteger('item_id');
            $t->decimal('qty', 14, 2);
            $t->string('remarks')->nullable();
        });
        Schema::create('btb_lcs', function (Blueprint $t) {
            $this->base($t);
            $t->string('lc_no');
            $t->unsignedBigInteger('export_lc_id')->nullable();
            $t->unsignedBigInteger('supplier_id')->nullable();
            $t->string('bank')->nullable();
            $t->decimal('value', 16, 2)->default(0);
            $t->string('currency', 5)->default('USD');
            $t->date('open_date')->nullable();
            $t->date('expiry_date')->nullable();
            $t->string('status', 20)->default('open');
            $t->timestamps();
        });
        Schema::create('purchase_orders', function (Blueprint $t) {
            $this->base($t);
            $t->string('po_no')->nullable();
            $t->unsignedBigInteger('supplier_id');
            $t->date('date');
            $t->unsignedBigInteger('order_id')->nullable();
            $t->unsignedBigInteger('requisition_id')->nullable();
            $t->unsignedBigInteger('btb_lc_id')->nullable();
            $t->date('delivery_date')->nullable();
            $t->string('currency', 5)->default('BDT');
            $t->string('status', 20)->default('draft');
            $t->decimal('total', 16, 2)->default(0);
            $t->text('notes')->nullable();
            $t->unsignedBigInteger('approved_by')->nullable();
            $t->timestamps();
        });
        Schema::create('purchase_order_lines', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('purchase_order_id')->index();
            $t->unsignedBigInteger('item_id');
            $t->decimal('qty', 14, 2);
            $t->decimal('rate', 14, 4)->default(0);
            $t->decimal('amount', 16, 2)->default(0);
            $t->decimal('received_qty', 14, 2)->default(0);
        });
        Schema::create('grns', function (Blueprint $t) {
            $this->base($t);
            $t->string('grn_no')->nullable();
            $t->unsignedBigInteger('purchase_order_id')->nullable();
            $t->unsignedBigInteger('supplier_id')->nullable();
            $t->unsignedBigInteger('order_id')->nullable();
            $t->date('date');
            $t->string('store', 20)->default('general');
            $t->string('challan_no')->nullable();
            $t->decimal('total', 16, 2)->default(0);
            $t->text('notes')->nullable();
            $t->timestamps();
        });
        Schema::create('grn_lines', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('grn_id')->index();
            $t->unsignedBigInteger('item_id');
            $t->unsignedBigInteger('po_line_id')->nullable();
            $t->decimal('qty', 14, 2);
            $t->decimal('rate', 14, 4)->default(0);
            $t->unsignedInteger('rolls')->nullable();
        });
        Schema::create('stock_issues', function (Blueprint $t) {
            $this->base($t);
            $t->string('issue_no')->nullable();
            $t->date('date');
            $t->string('type', 15)->default('issue'); // issue, return, transfer
            $t->string('store', 20)->default('general');
            $t->string('to_store', 20)->nullable();
            $t->unsignedBigInteger('order_id')->nullable();
            $t->string('department', 20)->nullable();
            $t->text('notes')->nullable();
            $t->unsignedBigInteger('created_by')->nullable();
            $t->timestamps();
        });
        Schema::create('stock_issue_lines', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('stock_issue_id')->index();
            $t->unsignedBigInteger('item_id');
            $t->decimal('qty', 14, 2);
        });
        Schema::create('stock_moves', function (Blueprint $t) {
            $this->base($t);
            $t->unsignedBigInteger('item_id')->index();
            $t->unsignedBigInteger('order_id')->nullable()->index();
            $t->string('store', 20)->default('general');
            $t->date('date');
            $t->string('type', 20);
            $t->decimal('qty', 14, 2);
            $t->decimal('rate', 14, 4)->default(0);
            $t->string('ref_type')->nullable();
            $t->unsignedBigInteger('ref_id')->nullable();
            $t->string('note')->nullable();
            $t->timestamps();
        });

        // ---------- Production ----------
        Schema::create('line_plans', function (Blueprint $t) {
            $this->base($t);
            $t->unsignedBigInteger('line_id')->index();
            $t->unsignedBigInteger('order_id');
            $t->date('date');
            $t->unsignedInteger('operators')->default(0);
            $t->unsignedInteger('helpers')->default(0);
            $t->decimal('working_hours', 5, 2)->default(10);
            $t->unsignedInteger('hourly_target')->default(0);
            $t->decimal('smv', 8, 2)->default(0);
            $t->timestamps();
            $t->unique(['line_id', 'date', 'order_id']);
        });
        Schema::create('hourly_outputs', function (Blueprint $t) {
            $this->base($t);
            $t->unsignedBigInteger('line_id')->index();
            $t->unsignedBigInteger('order_id')->index();
            $t->date('date')->index();
            $t->unsignedTinyInteger('hour');
            $t->unsignedInteger('qty')->default(0);
            $t->unsignedInteger('defect_qty')->default(0);
            $t->unsignedBigInteger('entered_by')->nullable();
            $t->timestamps();
            $t->unique(['line_id', 'order_id', 'date', 'hour']);
        });
        Schema::create('cuttings', function (Blueprint $t) {
            $this->base($t);
            $t->unsignedBigInteger('order_id')->index();
            $t->string('cutting_no')->nullable();
            $t->date('date');
            $t->string('color');
            $t->unsignedInteger('lay_no')->default(1);
            $t->decimal('marker_length', 8, 2)->nullable();
            $t->unsignedInteger('plies')->default(0);
            $t->json('ratio');
            $t->unsignedInteger('bundle_size')->default(20);
            $t->unsignedInteger('total_qty')->default(0);
            $t->timestamps();
        });
        Schema::create('bundles', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('cutting_id')->index();
            $t->unsignedBigInteger('order_id')->index();
            $t->string('bundle_no')->unique();
            $t->string('color');
            $t->string('size', 20);
            $t->unsignedInteger('qty');
            $t->string('status', 20)->default('cut');
            $t->timestamps();
        });
        Schema::create('production_entries', function (Blueprint $t) {
            $this->base($t);
            $t->unsignedBigInteger('order_id')->index();
            $t->string('stage', 20); // sewing_input, finishing, ironing, packing
            $t->date('date');
            $t->unsignedBigInteger('line_id')->nullable();
            $t->unsignedInteger('qty');
            $t->string('note')->nullable();
            $t->timestamps();
        });
        Schema::create('cartons', function (Blueprint $t) {
            $this->base($t);
            $t->unsignedBigInteger('order_id')->index();
            $t->unsignedInteger('carton_from');
            $t->unsignedInteger('carton_to');
            $t->string('color')->nullable();
            $t->string('size_ratio')->nullable();
            $t->unsignedInteger('pcs_per_carton');
            $t->decimal('net_weight', 8, 2)->nullable();
            $t->decimal('gross_weight', 8, 2)->nullable();
            $t->decimal('cbm', 8, 3)->nullable();
            $t->timestamps();
        });
        Schema::create('operations', function (Blueprint $t) {
            $this->base($t);
            $t->unsignedBigInteger('style_id')->nullable()->index();
            $t->string('name');
            $t->string('machine')->nullable();
            $t->decimal('smv', 8, 3)->default(0);
            $t->decimal('rate', 10, 4)->default(0);
            $t->timestamps();
        });
        Schema::create('piece_works', function (Blueprint $t) {
            $this->base($t);
            $t->unsignedBigInteger('employee_id')->index();
            $t->date('date')->index();
            $t->unsignedBigInteger('order_id')->nullable();
            $t->unsignedBigInteger('operation_id');
            $t->unsignedInteger('qty');
            $t->decimal('rate', 10, 4);
            $t->decimal('amount', 14, 2);
            $t->unsignedBigInteger('entered_by')->nullable();
            $t->timestamps();
        });

        // ---------- QC ----------
        Schema::create('defect_types', function (Blueprint $t) {
            $this->base($t);
            $t->string('name');
            $t->string('name_bn')->nullable();
            $t->string('severity', 10)->default('major');
            $t->timestamps();
        });
        Schema::create('qc_inspections', function (Blueprint $t) {
            $this->base($t);
            $t->string('type', 10)->default('endline');
            $t->unsignedBigInteger('line_id')->nullable();
            $t->unsignedBigInteger('order_id');
            $t->date('date')->index();
            $t->unsignedTinyInteger('hour')->nullable();
            $t->unsignedInteger('checked_qty');
            $t->unsignedInteger('defect_qty')->default(0);
            $t->unsignedInteger('rework_qty')->default(0);
            $t->unsignedInteger('reject_qty')->default(0);
            $t->json('defects')->nullable();
            $t->unsignedBigInteger('inspector_id')->nullable();
            $t->timestamps();
        });
        Schema::create('final_inspections', function (Blueprint $t) {
            $this->base($t);
            $t->unsignedBigInteger('order_id');
            $t->date('date');
            $t->unsignedInteger('lot_qty');
            $t->decimal('aql', 4, 1)->default(2.5);
            $t->unsignedInteger('sample_size')->default(0);
            $t->unsignedInteger('accept_no')->default(0);
            $t->unsignedInteger('reject_no')->default(0);
            $t->unsignedInteger('found_critical')->default(0);
            $t->unsignedInteger('found_major')->default(0);
            $t->unsignedInteger('found_minor')->default(0);
            $t->string('result', 10)->nullable();
            $t->string('inspector')->nullable();
            $t->text('remarks')->nullable();
            $t->timestamps();
        });

        // ---------- Commercial ----------
        Schema::create('export_lcs', function (Blueprint $t) {
            $this->base($t);
            $t->unsignedBigInteger('buyer_id')->nullable();
            $t->string('lc_no');
            $t->string('bank')->nullable();
            $t->date('issue_date')->nullable();
            $t->date('expiry_date')->nullable();
            $t->date('last_shipment_date')->nullable();
            $t->decimal('value', 16, 2)->default(0);
            $t->string('currency', 5)->default('USD');
            $t->string('status', 20)->default('open');
            $t->timestamps();
        });
        Schema::create('proforma_invoices', function (Blueprint $t) {
            $this->base($t);
            $t->unsignedBigInteger('buyer_id')->nullable();
            $t->unsignedBigInteger('order_id')->nullable();
            $t->unsignedBigInteger('export_lc_id')->nullable();
            $t->string('pi_no');
            $t->date('date');
            $t->unsignedInteger('quantity')->default(0);
            $t->decimal('unit_price', 10, 4)->default(0);
            $t->decimal('amount', 16, 2)->default(0);
            $t->string('currency', 5)->default('USD');
            $t->text('terms')->nullable();
            $t->timestamps();
        });
        Schema::create('commercial_invoices', function (Blueprint $t) {
            $this->base($t);
            $t->unsignedBigInteger('buyer_id')->nullable();
            $t->unsignedBigInteger('export_lc_id')->nullable();
            $t->unsignedBigInteger('order_id')->nullable();
            $t->string('invoice_no');
            $t->date('date');
            $t->string('exp_no')->nullable();
            $t->string('vessel')->nullable();
            $t->string('port_of_loading')->nullable();
            $t->string('destination')->nullable();
            $t->unsignedInteger('quantity')->default(0);
            $t->decimal('unit_price', 10, 4)->default(0);
            $t->decimal('amount', 16, 2)->default(0);
            $t->string('currency', 5)->default('USD');
            $t->unsignedInteger('cartons')->default(0);
            $t->decimal('net_weight', 12, 2)->nullable();
            $t->decimal('gross_weight', 12, 2)->nullable();
            $t->timestamps();
        });
        Schema::create('shipments', function (Blueprint $t) {
            $this->base($t);
            $t->unsignedBigInteger('order_id')->index();
            $t->date('planned_date');
            $t->date('ex_factory_date')->nullable();
            $t->string('mode', 10)->default('sea');
            $t->unsignedInteger('quantity')->default(0);
            $t->unsignedBigInteger('commercial_invoice_id')->nullable();
            $t->string('status', 20)->default('planned');
            $t->string('remarks')->nullable();
            $t->timestamps();
        });

        // ---------- Accounts ----------
        Schema::create('account_heads', function (Blueprint $t) {
            $this->base($t);
            $t->unsignedBigInteger('parent_id')->nullable();
            $t->string('code', 20);
            $t->string('name');
            $t->string('type', 15); // asset, liability, equity, income, expense
            $t->string('system_key', 40)->nullable();
            $t->timestamps();
        });
        Schema::create('vouchers', function (Blueprint $t) {
            $this->base($t);
            $t->string('voucher_no')->nullable();
            $t->string('type', 15); // payment, receipt, journal, contra
            $t->date('date')->index();
            $t->text('narration')->nullable();
            $t->string('status', 15)->default('posted');
            $t->string('ref_type')->nullable();
            $t->unsignedBigInteger('ref_id')->nullable();
            $t->unsignedBigInteger('order_id')->nullable();
            $t->decimal('total', 16, 2)->default(0);
            $t->unsignedBigInteger('created_by')->nullable();
            $t->unsignedBigInteger('approved_by')->nullable();
            $t->timestamps();
        });
        Schema::create('voucher_lines', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('voucher_id')->index();
            $t->unsignedBigInteger('account_head_id')->index();
            $t->decimal('debit', 16, 2)->default(0);
            $t->decimal('credit', 16, 2)->default(0);
            $t->unsignedBigInteger('order_id')->nullable();
            $t->string('note')->nullable();
        });

        // ---------- Compliance ----------
        Schema::create('fire_drills', function (Blueprint $t) {
            $this->base($t);
            $t->unsignedBigInteger('factory_id')->nullable();
            $t->date('date');
            $t->time('start_time')->nullable();
            $t->decimal('evacuation_minutes', 6, 2)->nullable();
            $t->unsignedInteger('participants')->default(0);
            $t->string('conducted_by')->nullable();
            $t->text('observations')->nullable();
            $t->timestamps();
        });
        Schema::create('trainings', function (Blueprint $t) {
            $this->base($t);
            $t->string('title');
            $t->date('date');
            $t->string('trainer')->nullable();
            $t->string('topic')->nullable();
            $t->unsignedInteger('participants')->default(0);
            $t->decimal('duration_hours', 5, 2)->nullable();
            $t->text('notes')->nullable();
            $t->timestamps();
        });
        Schema::create('compliance_documents', function (Blueprint $t) {
            $this->base($t);
            $t->unsignedBigInteger('factory_id')->nullable();
            $t->string('title');
            $t->string('doc_no')->nullable();
            $t->string('issued_by')->nullable();
            $t->date('issue_date')->nullable();
            $t->date('expiry_date')->nullable();
            $t->unsignedInteger('alert_days')->default(30);
            $t->string('file_path')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['compliance_documents', 'trainings', 'fire_drills', 'voucher_lines', 'vouchers', 'account_heads', 'shipments', 'commercial_invoices', 'proforma_invoices', 'export_lcs', 'final_inspections', 'qc_inspections', 'defect_types', 'piece_works', 'operations', 'cartons', 'production_entries', 'bundles', 'cuttings', 'hourly_outputs', 'line_plans', 'stock_moves', 'stock_issue_lines', 'stock_issues', 'grn_lines', 'grns', 'purchase_order_lines', 'purchase_orders', 'btb_lcs', 'requisition_lines', 'requisitions', 'items', 'suppliers', 'samples', 'tna_tasks', 'tna_templates', 'bom_items', 'costings', 'order_breakdowns', 'orders', 'styles', 'brands', 'agents', 'seasons', 'buyers'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
