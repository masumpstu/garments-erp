<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('factories', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('company_id')->index();
            $t->string('name');
            $t->string('name_bn')->nullable();
            $t->string('code', 30)->nullable();
            $t->text('address')->nullable();
            $t->string('phone')->nullable();
            $t->timestamps();
        });
        Schema::create('units', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('company_id')->index();
            $t->unsignedBigInteger('factory_id')->index();
            $t->string('name');
            $t->string('name_bn')->nullable();
            $t->string('code', 30)->nullable();
            $t->timestamps();
        });
        Schema::create('departments', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('company_id')->index();
            $t->string('name');
            $t->string('name_bn')->nullable();
            $t->string('code', 30)->nullable();
            $t->timestamps();
        });
        Schema::create('sections', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('company_id')->index();
            $t->unsignedBigInteger('department_id')->index();
            $t->string('name');
            $t->string('name_bn')->nullable();
            $t->timestamps();
        });
        Schema::create('lines', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('company_id')->index();
            $t->unsignedBigInteger('factory_id')->nullable()->index();
            $t->unsignedBigInteger('unit_id')->nullable()->index();
            $t->unsignedBigInteger('section_id')->nullable();
            $t->string('name');
            $t->string('code', 30)->nullable();
            $t->unsignedInteger('capacity_operators')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });
        Schema::create('wage_grades', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('company_id')->index();
            $t->string('name');
            $t->string('name_bn')->nullable();
            $t->string('category', 20)->default('worker'); // worker / staff
            $t->unsignedInteger('sort')->default(0);
            $t->timestamps();
        });
        Schema::create('wage_grade_versions', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('wage_grade_id')->index();
            $t->date('effective_from');
            $t->decimal('gross', 14, 2);
            $t->decimal('basic', 14, 2)->nullable();
            $t->decimal('house_rent_pct', 6, 2)->nullable();
            $t->decimal('house_rent', 14, 2)->nullable();
            $t->decimal('medical', 14, 2)->nullable();
            $t->decimal('conveyance', 14, 2)->nullable();
            $t->decimal('food', 14, 2)->nullable();
            $t->boolean('components_verified')->default(false);
            $t->string('source_note')->nullable();
            $t->timestamps();
        });
        Schema::create('designations', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('company_id')->index();
            $t->unsignedBigInteger('department_id')->nullable();
            $t->unsignedBigInteger('wage_grade_id')->nullable();
            $t->string('name');
            $t->string('name_bn')->nullable();
            $t->string('category', 20)->default('worker');
            $t->timestamps();
        });

        Schema::create('employees', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('company_id')->index();
            $t->unsignedBigInteger('factory_id')->nullable()->index();
            $t->unsignedBigInteger('unit_id')->nullable()->index();
            $t->unsignedBigInteger('department_id')->nullable()->index();
            $t->unsignedBigInteger('section_id')->nullable()->index();
            $t->unsignedBigInteger('line_id')->nullable()->index();
            $t->unsignedBigInteger('designation_id')->nullable()->index();
            $t->unsignedBigInteger('wage_grade_id')->nullable()->index();
            $t->unsignedBigInteger('shift_id')->nullable();
            $t->string('employee_code', 40)->unique();
            $t->string('punch_card_no', 40)->nullable()->index();
            $t->string('name');
            $t->string('name_bn')->nullable();
            $t->string('father_name')->nullable();
            $t->string('mother_name')->nullable();
            $t->string('spouse_name')->nullable();
            $t->string('gender', 10)->default('female');
            $t->date('dob')->nullable();
            $t->string('nid', 30)->nullable();
            $t->string('birth_cert_no', 30)->nullable();
            $t->string('blood_group', 5)->nullable();
            $t->string('religion', 20)->nullable();
            $t->string('marital_status', 20)->nullable();
            $t->string('phone', 20)->nullable();
            $t->string('email')->nullable();
            $t->text('present_address')->nullable();
            $t->text('permanent_address')->nullable();
            $t->string('photo')->nullable();
            $t->date('joining_date');
            $t->string('employee_type', 10)->default('worker'); // worker / staff
            $t->string('salary_type', 10)->default('fixed'); // fixed / piece
            $t->string('status', 20)->default('probation'); // probation, active, separated
            $t->date('probation_end_date')->nullable();
            $t->date('confirmation_date')->nullable();
            $t->string('nominee_name')->nullable();
            $t->string('nominee_relation')->nullable();
            $t->string('nominee_nid', 30)->nullable();
            $t->string('nominee_phone', 20)->nullable();
            $t->decimal('nominee_share_pct', 5, 2)->nullable();
            $t->string('payment_method', 10)->default('cash');
            $t->string('bank_name')->nullable();
            $t->string('bank_branch')->nullable();
            $t->string('bank_account', 40)->nullable();
            $t->string('mobile_bank_no', 20)->nullable();
            $t->json('education')->nullable();
            $t->json('experience')->nullable();
            $t->decimal('tax_monthly', 12, 2)->default(0);
            $t->boolean('stamp_applicable')->default(true);
            $t->date('separated_at')->nullable();
            $t->timestamps();
        });
        Schema::create('employee_documents', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('employee_id')->index();
            $t->string('title');
            $t->string('file_path');
            $t->date('expiry_date')->nullable();
            $t->timestamps();
        });
        Schema::create('employee_salaries', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('employee_id')->index();
            $t->date('effective_from');
            $t->decimal('gross', 14, 2);
            $t->decimal('basic', 14, 2);
            $t->decimal('house_rent', 14, 2)->default(0);
            $t->decimal('medical', 14, 2)->default(0);
            $t->decimal('conveyance', 14, 2)->default(0);
            $t->decimal('food', 14, 2)->default(0);
            $t->decimal('other', 14, 2)->default(0);
            $t->string('source', 20)->default('grade'); // grade, custom, increment, promotion
            $t->string('note')->nullable();
            $t->timestamps();
        });
        Schema::create('job_applications', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('company_id')->index();
            $t->unsignedBigInteger('designation_id')->nullable();
            $t->unsignedBigInteger('department_id')->nullable();
            $t->string('name');
            $t->string('name_bn')->nullable();
            $t->string('father_name')->nullable();
            $t->string('gender', 10)->default('female');
            $t->string('phone', 20)->nullable();
            $t->string('nid', 30)->nullable();
            $t->date('dob')->nullable();
            $t->text('address')->nullable();
            $t->date('applied_at')->nullable();
            $t->date('interview_date')->nullable();
            $t->unsignedTinyInteger('interview_score')->nullable();
            $t->string('status', 20)->default('applied');
            $t->decimal('offered_gross', 14, 2)->nullable();
            $t->unsignedBigInteger('wage_grade_id')->nullable();
            $t->date('expected_joining')->nullable();
            $t->unsignedBigInteger('employee_id')->nullable();
            $t->text('notes')->nullable();
            $t->timestamps();
        });
        Schema::create('hr_actions', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('company_id')->index();
            $t->unsignedBigInteger('employee_id')->index();
            $t->string('type', 20); // confirmation, promotion, increment, transfer, showcause, warning
            $t->date('effective_date');
            $t->string('reference_no')->nullable();
            $t->json('details')->nullable();
            $t->text('letter_body')->nullable();
            $t->string('status', 20)->default('pending');
            $t->unsignedBigInteger('created_by')->nullable();
            $t->unsignedBigInteger('approved_by')->nullable();
            $t->timestamps();
        });
        Schema::create('leave_types', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('company_id')->index();
            $t->string('code', 10);
            $t->string('name');
            $t->string('name_bn')->nullable();
            $t->decimal('days_per_year', 6, 2)->default(0);
            $t->boolean('is_paid')->default(true);
            $t->boolean('is_earned')->default(false);
            $t->unsignedInteger('earn_per_days')->nullable();
            $t->unsignedInteger('max_accumulate')->nullable();
            $t->boolean('encashable')->default(false);
            $t->unsignedInteger('min_service_days')->default(0);
            $t->string('gender', 10)->nullable();
            $t->unsignedInteger('max_per_application')->nullable();
            $t->text('notes')->nullable();
            $t->timestamps();
        });
        Schema::create('leave_applications', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('company_id')->index();
            $t->unsignedBigInteger('employee_id')->index();
            $t->unsignedBigInteger('leave_type_id');
            $t->date('from_date');
            $t->date('to_date');
            $t->decimal('days', 6, 2);
            $t->text('reason')->nullable();
            $t->string('document')->nullable();
            $t->string('status', 20)->default('pending');
            $t->unsignedBigInteger('applied_by')->nullable();
            $t->unsignedBigInteger('approved_by')->nullable();
            $t->timestamp('approved_at')->nullable();
            $t->timestamps();
        });
        Schema::create('leave_encashments', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('company_id')->index();
            $t->unsignedBigInteger('employee_id')->index();
            $t->unsignedSmallInteger('year');
            $t->decimal('days', 6, 2);
            $t->decimal('rate', 12, 2);
            $t->decimal('amount', 14, 2);
            $t->string('status', 20)->default('pending');
            $t->date('pay_month')->nullable();
            $t->timestamps();
        });
        Schema::create('separations', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('company_id')->index();
            $t->unsignedBigInteger('employee_id')->index();
            $t->string('type', 20); // resignation, termination, discharge, dismissal, retirement, death
            $t->date('notice_date');
            $t->date('last_working_date');
            $t->unsignedInteger('notice_given_days')->default(0);
            $t->text('reason')->nullable();
            $t->string('status', 20)->default('pending');
            $t->json('settlement')->nullable();
            $t->decimal('total_payable', 14, 2)->nullable();
            $t->unsignedBigInteger('approved_by')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['separations', 'leave_encashments', 'leave_applications', 'leave_types', 'hr_actions', 'job_applications', 'employee_salaries', 'employee_documents', 'employees', 'designations', 'wage_grade_versions', 'wage_grades', 'lines', 'sections', 'departments', 'units', 'factories'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
