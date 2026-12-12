<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shifts', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('company_id')->index();
            $t->string('name');
            $t->string('code', 20)->nullable();
            $t->time('start_time');
            $t->time('end_time');
            $t->unsignedInteger('break_minutes')->default(60);
            $t->unsignedInteger('grace_minutes')->default(10);
            $t->unsignedInteger('early_out_grace')->default(0);
            $t->decimal('half_day_hours', 4, 2)->default(4);
            $t->boolean('is_night')->default(false);
            $t->timestamps();
        });
        Schema::create('rosters', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('company_id')->index();
            $t->unsignedBigInteger('employee_id')->nullable()->index();
            $t->unsignedBigInteger('line_id')->nullable()->index();
            $t->unsignedBigInteger('shift_id');
            $t->date('from_date');
            $t->date('to_date');
            $t->string('note')->nullable();
            $t->timestamps();
        });
        Schema::create('holidays', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('company_id')->index();
            $t->date('date');
            $t->string('name');
            $t->string('type', 20)->default('festival'); // festival, govt, general, weekend_swap
            $t->timestamps();
        });
        Schema::create('attendance_devices', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('company_id')->index();
            $t->string('name');
            $t->string('serial_no')->nullable();
            $t->string('location')->nullable();
            $t->string('type', 20)->default('in_out'); // in_out, gate
            $t->string('api_token', 80)->unique();
            $t->timestamp('last_push_at')->nullable();
            $t->timestamps();
        });
        Schema::create('raw_punches', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('company_id')->index();
            $t->unsignedBigInteger('employee_id')->nullable()->index();
            $t->string('card_no', 40)->index();
            $t->dateTime('punch_time');
            $t->unsignedBigInteger('device_id')->nullable();
            $t->string('source', 20)->default('device');
            $t->string('direction', 5)->nullable();
            $t->boolean('processed')->default(false);
            $t->timestamps();
            $t->unique(['card_no', 'punch_time']);
        });
        Schema::create('attendance_days', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('company_id')->index();
            $t->unsignedBigInteger('employee_id');
            $t->date('date');
            $t->unsignedBigInteger('shift_id')->nullable();
            $t->dateTime('in_time')->nullable();
            $t->dateTime('out_time')->nullable();
            $t->string('status', 15)->default('absent');
            $t->unsignedInteger('late_minutes')->default(0);
            $t->unsignedInteger('early_minutes')->default(0);
            $t->unsignedInteger('worked_minutes')->default(0);
            $t->unsignedInteger('ot_minutes')->default(0);
            $t->unsignedInteger('ot_approved_minutes')->nullable();
            $t->boolean('ot_flag')->default(false);
            $t->string('ot_flag_reason')->nullable();
            $t->boolean('is_night')->default(false);
            $t->boolean('manual')->default(false);
            $t->string('remarks')->nullable();
            $t->timestamps();
            $t->unique(['employee_id', 'date']);
            $t->index('date');
        });
        Schema::create('attendance_corrections', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('company_id')->index();
            $t->unsignedBigInteger('employee_id')->index();
            $t->date('date');
            $t->dateTime('new_in')->nullable();
            $t->dateTime('new_out')->nullable();
            $t->string('new_status', 15)->nullable();
            $t->text('reason');
            $t->json('old_values')->nullable();
            $t->string('status', 20)->default('pending');
            $t->unsignedBigInteger('requested_by')->nullable();
            $t->unsignedBigInteger('approved_by')->nullable();
            $t->timestamp('approved_at')->nullable();
            $t->timestamps();
        });
        Schema::create('ot_approvals', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('company_id')->index();
            $t->date('date');
            $t->unsignedBigInteger('line_id')->nullable();
            $t->unsignedBigInteger('department_id')->nullable();
            $t->unsignedBigInteger('employee_id')->nullable();
            $t->decimal('max_hours', 4, 2)->default(2);
            $t->text('reason')->nullable();
            $t->string('status', 20)->default('pending');
            $t->unsignedBigInteger('requested_by')->nullable();
            $t->unsignedBigInteger('approved_by')->nullable();
            $t->timestamps();
        });

        Schema::create('payroll_runs', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('company_id')->index();
            $t->unsignedBigInteger('factory_id')->nullable();
            $t->unsignedBigInteger('unit_id')->nullable();
            $t->date('month');
            $t->string('status', 20)->default('draft'); // processing, draft, review, approved, locked
            $t->unsignedInteger('employees_count')->default(0);
            $t->unsignedInteger('processed_count')->default(0);
            $t->decimal('total_gross', 16, 2)->default(0);
            $t->decimal('total_ot', 16, 2)->default(0);
            $t->decimal('total_deduction', 16, 2)->default(0);
            $t->decimal('total_net', 16, 2)->default(0);
            $t->text('notes')->nullable();
            $t->unsignedBigInteger('created_by')->nullable();
            $t->unsignedBigInteger('reviewed_by')->nullable();
            $t->unsignedBigInteger('approved_by')->nullable();
            $t->unsignedBigInteger('locked_by')->nullable();
            $t->timestamp('locked_at')->nullable();
            $t->timestamps();
        });
        Schema::create('payroll_items', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('payroll_run_id')->index();
            $t->unsignedBigInteger('employee_id')->index();
            $t->unsignedSmallInteger('month_days')->default(30);
            $t->decimal('payable_days', 6, 2)->default(0);
            $t->decimal('present_days', 6, 2)->default(0);
            $t->decimal('absent_days', 6, 2)->default(0);
            $t->decimal('leave_days', 6, 2)->default(0);
            $t->decimal('holiday_days', 6, 2)->default(0);
            $t->decimal('weekend_days', 6, 2)->default(0);
            $t->unsignedSmallInteger('late_days')->default(0);
            $t->unsignedSmallInteger('night_days')->default(0);
            $t->decimal('ot_hours', 8, 2)->default(0);
            foreach (['gross', 'basic', 'house_rent', 'medical', 'conveyance', 'food', 'ot_rate', 'ot_amount', 'attendance_bonus', 'night_allowance', 'tiffin', 'holiday_pay', 'incentive', 'piece_earning', 'topup', 'other_earning', 'gross_earning', 'absent_deduction', 'advance_deduction', 'stamp', 'tax', 'other_deduction', 'total_deduction', 'net_pay'] as $c) {
                $t->decimal($c, 14, 2)->default(0);
            }
            $t->string('payment_method', 10)->default('cash');
            $t->json('breakdown')->nullable();
            $t->timestamps();
            $t->unique(['payroll_run_id', 'employee_id']);
        });
        Schema::create('payroll_adjustments', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('company_id')->index();
            $t->unsignedBigInteger('employee_id')->index();
            $t->date('month');
            $t->string('type', 15); // earning / deduction
            $t->string('head', 30); // incentive, arrear, other, fine, ...
            $t->decimal('amount', 14, 2);
            $t->string('note')->nullable();
            $t->timestamps();
        });
        Schema::create('loans', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('company_id')->index();
            $t->unsignedBigInteger('employee_id')->index();
            $t->string('type', 15)->default('advance');
            $t->decimal('amount', 14, 2);
            $t->decimal('installment', 14, 2);
            $t->date('start_month');
            $t->decimal('paid_amount', 14, 2)->default(0);
            $t->string('status', 15)->default('running');
            $t->string('note')->nullable();
            $t->timestamps();
        });
        Schema::create('loan_repayments', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('loan_id')->index();
            $t->unsignedBigInteger('payroll_item_id')->nullable()->index();
            $t->date('month');
            $t->decimal('amount', 14, 2);
            $t->timestamps();
        });
        Schema::create('bonus_runs', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('company_id')->index();
            $t->string('title');
            $t->date('festival_date');
            $t->string('basis', 10)->default('basic');
            $t->decimal('percent', 6, 2)->default(100);
            $t->unsignedInteger('min_service_months')->default(12);
            $t->boolean('prorate_below')->default(false);
            $t->string('status', 15)->default('draft');
            $t->decimal('total', 16, 2)->default(0);
            $t->timestamps();
        });
        Schema::create('bonus_items', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('bonus_run_id')->index();
            $t->unsignedBigInteger('employee_id')->index();
            $t->unsignedInteger('service_months');
            $t->decimal('base_amount', 14, 2);
            $t->decimal('percent', 6, 2);
            $t->decimal('amount', 14, 2);
            $t->timestamps();
        });
        Schema::create('increment_runs', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('company_id')->index();
            $t->date('effective_from');
            $t->decimal('percent', 6, 2);
            $t->unsignedInteger('min_service_months')->default(12);
            $t->string('applies_to', 10)->default('worker');
            $t->string('status', 15)->default('draft');
            $t->timestamps();
        });
        Schema::create('increment_items', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('increment_run_id')->index();
            $t->unsignedBigInteger('employee_id')->index();
            $t->decimal('old_basic', 14, 2);
            $t->decimal('new_basic', 14, 2);
            $t->decimal('old_gross', 14, 2);
            $t->decimal('new_gross', 14, 2);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['increment_items', 'increment_runs', 'bonus_items', 'bonus_runs', 'loan_repayments', 'loans', 'payroll_adjustments', 'payroll_items', 'payroll_runs', 'ot_approvals', 'attendance_corrections', 'attendance_days', 'raw_punches', 'attendance_devices', 'holidays', 'rosters', 'shifts'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
