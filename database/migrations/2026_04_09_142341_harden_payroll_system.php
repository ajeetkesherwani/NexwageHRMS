<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Audit Logs for sensitive HR/Payroll changes
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('module'); // e.g., Payroll, Salary, Attendance
            $table->string('action'); // e.g., Update, Create, Delete, Locked
            $table->unsignedBigInteger('target_id')->nullable();
            $table->json('old_data')->nullable();
            $table->json('new_data')->nullable();
            $table->string('ip_address')->nullable();
            $table->timestamps();

            $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');
        });

        // 2. Payroll Policies (Tenant specific rules)
        Schema::create('payroll_policies', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id');
            $table->json('rules'); // Snapshot of PF, ESI, TDS settings
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');
        });

        // 3. Upgrading Payroll Batches for Versioning and Financial Year
        Schema::table('payroll_batches', function (Blueprint $table) {
            $table->unsignedBigInteger('financial_year_id')->nullable()->after('company_id');
            $table->json('rules_snapshot')->nullable()->after('status');
            
            if (Schema::hasTable('financial_years')) {
                $table->foreign('financial_year_id')->references('id')->on('financial_years')->onDelete('set null');
            }
        });

        // 4. Upgrading Batch Items for TDS Accuracy
        Schema::table('payroll_batch_items', function (Blueprint $table) {
            $table->decimal('ytd_earnings', 15, 2)->default(0)->after('net_salary');
            $table->decimal('ytd_tax_deducted', 15, 2)->default(0)->after('ytd_earnings');
            $table->decimal('taxable_income', 15, 2)->default(0)->after('ytd_tax_deducted');
            $table->enum('tax_regime', ['old', 'new'])->default('new')->after('taxable_income');
            $table->integer('remaining_months')->default(0)->after('tax_regime');
        });
    }

    public function down(): void
    {
        Schema::table('payroll_batch_items', function (Blueprint $table) {
            $table->dropColumn(['ytd_earnings', 'ytd_tax_deducted', 'taxable_income', 'tax_regime', 'remaining_months']);
        });

        Schema::table('payroll_batches', function (Blueprint $table) {
            $table->dropForeign(['financial_year_id']);
            $table->dropColumn(['financial_year_id', 'rules_snapshot']);
        });

        Schema::dropIfExists('payroll_policies');
        Schema::dropIfExists('audit_logs');
    }
};
