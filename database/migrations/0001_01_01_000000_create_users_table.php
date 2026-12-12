<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('companies', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('name_bn')->nullable();
            $t->string('short_code', 20)->nullable();
            $t->text('address')->nullable();
            $t->text('address_bn')->nullable();
            $t->string('phone')->nullable();
            $t->string('email')->nullable();
            $t->string('website')->nullable();
            $t->string('logo')->nullable();
            $t->string('bin_no')->nullable();
            $t->string('currency', 10)->default('BDT');
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('roles', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('slug')->unique();
            $t->boolean('is_system')->default(false);
            $t->timestamps();
        });

        Schema::create('role_permissions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('role_id')->constrained()->cascadeOnDelete();
            $t->string('permission', 80);
            $t->unique(['role_id', 'permission']);
        });

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('username')->nullable()->unique();
            $table->string('phone')->nullable();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->foreignId('role_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedBigInteger('company_id')->nullable()->index();
            $table->unsignedBigInteger('factory_id')->nullable()->index();
            $table->unsignedBigInteger('unit_id')->nullable()->index();
            $table->unsignedBigInteger('employee_id')->nullable()->index();
            $table->string('locale', 5)->default('bn');
            $table->string('numerals', 5)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_login_at')->nullable();
            $table->timestamp('password_changed_at')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });

        Schema::create('settings', function (Blueprint $t) {
            $t->string('key', 100)->primary();
            $t->longText('value')->nullable();
            $t->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id')->nullable()->index();
            $t->unsignedBigInteger('company_id')->nullable()->index();
            $t->string('auditable_type');
            $t->unsignedBigInteger('auditable_id')->nullable();
            $t->string('event', 30);
            $t->longText('old_values')->nullable();
            $t->longText('new_values')->nullable();
            $t->string('ip', 45)->nullable();
            $t->string('url')->nullable();
            $t->timestamp('created_at')->nullable()->index();
            $t->index(['auditable_type', 'auditable_id']);
        });

        Schema::create('login_histories', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id')->nullable()->index();
            $t->string('login')->nullable();
            $t->string('ip', 45)->nullable();
            $t->text('user_agent')->nullable();
            $t->boolean('success')->default(true);
            $t->timestamp('created_at')->nullable();
        });

        Schema::create('custom_fonts', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('family');
            $t->string('file_path');
            $t->timestamps();
        });

        Schema::create('sms_logs', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('company_id')->nullable();
            $t->string('to', 30);
            $t->text('message');
            $t->string('status', 20)->default('queued');
            $t->text('response')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['sms_logs', 'custom_fonts', 'login_histories', 'audit_logs', 'settings', 'sessions', 'password_reset_tokens', 'users', 'role_permissions', 'roles', 'companies'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
