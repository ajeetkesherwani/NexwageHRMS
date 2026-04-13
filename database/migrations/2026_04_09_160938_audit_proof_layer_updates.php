<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Idempotency for Payroll Batches
        Schema::table('payroll_batches', function (Blueprint $table) {
            // Unique constraint to prevent double payroll for same company + month
            $table->unique(['company_id', 'month_year'], 'unique_company_month_payroll');
            $table->string('idempotency_key')->nullable()->unique()->after('status');
        });

        // 2. Forensic Audit Log Enhancement
        Schema::table('audit_logs', function (Blueprint $table) {
            $table->string('action_type')->nullable()->after('action'); // download, payroll_run, update
            $table->json('metadata')->nullable()->after('new_data');
        });
    }

    public function down(): void
    {
        Schema::table('audit_logs', function (Blueprint $table) {
            $table->dropColumn(['action_type', 'metadata']);
        });

        Schema::table('payroll_batches', function (Blueprint $table) {
            $table->dropUnique('unique_company_month_payroll');
            $table->dropColumn('idempotency_key');
        });
    }
};
