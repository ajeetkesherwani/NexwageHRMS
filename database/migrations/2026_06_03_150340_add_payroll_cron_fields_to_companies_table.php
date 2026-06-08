<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            if (!Schema::hasColumn('companies', 'payroll_run_date_type')) {
                $table->string('payroll_run_date_type')->nullable()->comment('current_month or next_month');
            }
            if (!Schema::hasColumn('companies', 'payroll_run_time')) {
                $table->time('payroll_run_time')->nullable();
            }
            if (!Schema::hasColumn('companies', 'last_payroll_run_at')) {
                $table->timestamp('last_payroll_run_at')->nullable();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn(['payroll_run_date_type', 'payroll_run_time', 'last_payroll_run_at']);
        });
    }
};
