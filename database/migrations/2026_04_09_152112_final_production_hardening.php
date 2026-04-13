<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Backup Logs
        if (!Schema::hasTable('backup_logs')) {
            Schema::create('backup_logs', function (Blueprint $table) {
                $table->id();
                $table->string('status'); // success, failed
                $table->string('file_path')->nullable();
                $table->text('error_message')->nullable();
                $table->timestamps();
            });
        }

        // 2. Audit Logs Update
        Schema::table('audit_logs', function (Blueprint $table) {
            if (!Schema::hasColumn('audit_logs', 'user_agent')) {
                $table->string('user_agent')->nullable()->after('ip_address');
            }
        });

        // 3. Performance Indexes
        Schema::table('employees', function (Blueprint $table) {
            $table->index('company_id');
            $table->index('staff_id');
        });

        Schema::table('payroll_batch_items', function (Blueprint $table) {
            $table->index(['payroll_batch_id', 'employee_id']);
            $table->index('created_at');
        });

        Schema::table('payroll_batches', function (Blueprint $table) {
            $table->index(['company_id', 'month_year']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::table('payroll_batches', function (Blueprint $table) {
            $table->dropIndex(['company_id', 'month_year']);
            $table->dropIndex(['status']);
        });

        Schema::table('payroll_batch_items', function (Blueprint $table) {
            $table->dropIndex(['payroll_batch_id', 'employee_id']);
            $table->dropIndex(['created_at']);
        });

        Schema::table('employees', function (Blueprint $table) {
            $table->dropIndex(['company_id']);
            $table->dropIndex(['staff_id']);
        });

        Schema::table('audit_logs', function (Blueprint $table) {
            $table->dropColumn('user_agent');
        });

        Schema::dropIfExists('backup_logs');
    }
};
