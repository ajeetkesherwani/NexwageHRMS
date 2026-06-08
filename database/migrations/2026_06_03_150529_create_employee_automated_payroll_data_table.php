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
        Schema::create('employee_automated_payroll_data', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('financial_year_id')->constrained('financial_years')->cascadeOnDelete();
            $table->foreignId('payroll_batch_id')->nullable()->constrained('payroll_batches')->nullOnDelete();
            $table->string('month_year'); // Format: YYYY-MM
            
            // Financial Columns
            $table->decimal('basic_salary', 15, 2)->default(0);
            $table->decimal('hra', 15, 2)->default(0);
            $table->decimal('gross_earnings', 15, 2)->default(0);
            $table->decimal('net_salary', 15, 2)->default(0);
            $table->decimal('pf_employee', 15, 2)->default(0);
            $table->decimal('pf_employer', 15, 2)->default(0);
            $table->decimal('esi_employee', 15, 2)->default(0);
            $table->decimal('esi_employer', 15, 2)->default(0);
            $table->decimal('professional_tax', 15, 2)->default(0);
            $table->decimal('tds', 15, 2)->default(0);
            $table->decimal('total_deductions', 15, 2)->default(0);
            $table->decimal('variable_income_total', 15, 2)->default(0);
            $table->decimal('advance_tax_on_variable', 15, 2)->default(0);
            $table->decimal('lop_days', 8, 2)->default(0);
            $table->decimal('proration_factor', 8, 4)->default(1);
            
            // Breakdowns
            $table->json('earnings_breakdown')->nullable();
            $table->json('deductions_breakdown')->nullable();
            $table->json('statutory_breakdown')->nullable();
            
            // Status & Auditing
            $table->enum('status', ['draft', 'reviewed', 'declared', 'rejected'])->default('draft');
            $table->boolean('has_error')->default(false);
            $table->text('error_message')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('declared_at')->nullable();
            
            $table->timestamps();

            // Idempotency Constraint
            $table->unique(['employee_id', 'company_id', 'month_year'], 'emp_comp_month_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('employee_automated_payroll_data');
    }
};
