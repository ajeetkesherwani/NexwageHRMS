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
        Schema::create('employee_variable_tax_audits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('payroll_batch_id')->nullable()->constrained('payroll_batches')->nullOnDelete();
            $table->foreignId('financial_year_id')->constrained('financial_years')->cascadeOnDelete();
            $table->string('month_year');
            $table->decimal('variable_taxable_total', 15, 2)->default(0);
            $table->decimal('advance_tax_amount', 15, 2)->default(0);
            $table->decimal('new_yearly_projection', 15, 2)->default(0);
            $table->decimal('total_annual_tax', 15, 2)->default(0);
            $table->decimal('tax_already_paid', 15, 2)->default(0);
            $table->decimal('adjusted_monthly_tds', 15, 2)->default(0);
            $table->decimal('current_month_tds', 15, 2)->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('employee_variable_tax_audits');
    }
};
