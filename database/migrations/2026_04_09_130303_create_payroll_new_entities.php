<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Salary Components (Earnings & Deductions)
        Schema::create('salary_components', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id');
            $table->string('name');
            $table->string('code')->unique(); // e.g., BASIC, HRA, PF_EMP
            $table->enum('type', ['earning', 'deduction']);
            $table->enum('calculation_type', ['fixed', 'percentage']);
            $table->decimal('default_value', 15, 2)->default(0);
            $table->unsignedBigInteger('parent_component_id')->nullable(); // For percentage calculations
            $table->boolean('is_statutory')->default(false);
            $table->boolean('is_taxable')->default(true);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');
        });

        // 2. Employee Salary Structure
        Schema::create('employee_salary_structures', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id');
            $table->unsignedBigInteger('employee_id');
            $table->unsignedBigInteger('salary_component_id');
            $table->decimal('amount', 15, 2);
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');
            $table->foreign('employee_id')->references('id')->on('employees')->onDelete('cascade');
            $table->foreign('salary_component_id')->references('id')->on('salary_components')->onDelete('cascade');
        });

        // 3. Financial Years (April to March)
        Schema::create('financial_years', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id');
            $table->string('name'); // e.g., 2024-25
            $table->date('start_date');
            $table->date('end_date');
            $table->boolean('is_current')->default(false);
            $table->timestamps();

            $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');
        });

        // 4. Payroll Batches
        Schema::create('payroll_batches', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id');
            $table->string('month_year'); // F-Y format or similar
            $table->date('processing_date');
            $table->enum('status', ['draft', 'processing', 'completed', 'locked'])->default('draft');
            $table->decimal('total_earnings', 15, 2)->default(0);
            $table->decimal('total_deductions', 15, 2)->default(0);
            $table->decimal('net_payable', 15, 2)->default(0);
            $table->unsignedBigInteger('created_by');
            $table->timestamps();

            $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');
        });

        // 5. Payroll Batch Items (Records per employee per month)
        Schema::create('payroll_batch_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('payroll_batch_id');
            $table->unsignedBigInteger('employee_id');
            $table->decimal('basic_salary', 15, 2);
            $table->decimal('gross_earnings', 15, 2);
            $table->decimal('total_deductions', 15, 2);
            $table->decimal('net_salary', 15, 2);
            $table->decimal('lop_days', 5, 2)->default(0);
            $table->decimal('lop_amount', 15, 2)->default(0);
            $table->json('earnings_breakdown'); // Breakdown of all earning components
            $table->json('deductions_breakdown'); // Breakdown of all deduction components
            $table->json('statutory_breakdown'); // PF, ESI, PT breakdown
            $table->timestamps();

            $table->foreign('payroll_batch_id')->references('id')->on('payroll_batches')->onDelete('cascade');
            $table->foreign('employee_id')->references('id')->on('employees')->onDelete('cascade');
        });

        // 6. Tax Declarations
        Schema::create('tax_declarations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id');
            $table->unsignedBigInteger('employee_id');
            $table->unsignedBigInteger('financial_year_id');
            $table->string('section'); // e.g., 80C, 80D, HRA
            $table->string('particulars');
            $table->decimal('declared_amount', 15, 2);
            $table->decimal('verified_amount', 15, 2)->nullable();
            $table->string('proof_file')->nullable();
            $table->enum('status', ['pending', 'verified', 'rejected'])->default('pending');
            $table->timestamps();

            $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');
            $table->foreign('employee_id')->references('id')->on('employees')->onDelete('cascade');
            $table->foreign('financial_year_id')->references('id')->on('financial_years')->onDelete('cascade');
        });

        // 7. Salary Arrears
        Schema::create('salary_arrears', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id');
            $table->unsignedBigInteger('employee_id');
            $table->string('month_year_for');
            $table->decimal('amount', 15, 2);
            $table->string('reason');
            $table->boolean('is_processed')->default(false);
            $table->unsignedBigInteger('payroll_batch_id')->nullable();
            $table->timestamps();

            $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');
            $table->foreign('employee_id')->references('id')->on('employees')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('salary_arrears');
        Schema::dropIfExists('tax_declarations');
        Schema::dropIfExists('payroll_batch_items');
        Schema::dropIfExists('payroll_batches');
        Schema::dropIfExists('financial_years');
        Schema::dropIfExists('employee_salary_structures');
        Schema::dropIfExists('salary_components');
    }
};
