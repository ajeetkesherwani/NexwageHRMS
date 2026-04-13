<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Employee Loans
        Schema::create('employee_loans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id');
            $table->unsignedBigInteger('employee_id');
            $table->decimal('loan_amount', 15, 2);
            $table->decimal('emi_amount', 15, 2);
            $table->decimal('remaining_balance', 15, 2);
            $table->string('start_month_year'); // e.g., April-2026
            $table->string('status')->default('active'); // active, completed, paused
            $table->timestamps();

            $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');
            $table->foreign('employee_id')->references('id')->on('employees')->onDelete('cascade');
        });

        // 2. Variable Payments (Bonus/Incentive)
        Schema::create('employee_variable_payments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id');
            $table->unsignedBigInteger('employee_id');
            $table->string('type'); // bonus, incentive, performance
            $table->decimal('amount', 15, 2);
            $table->string('month_year');
            $table->text('description')->nullable();
            $table->boolean('is_processed')->default(false);
            $table->timestamps();

            $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');
            $table->foreign('employee_id')->references('id')->on('employees')->onDelete('cascade');
        });

        // 3. Professional Tax Slabs
        Schema::create('professional_tax_slabs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id');
            $table->string('state');
            $table->decimal('salary_from', 15, 2);
            $table->decimal('salary_to', 15, 2)->nullable();
            $table->decimal('tax_amount', 10, 2);
            $table->timestamps();

            $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');
        });

        // 4. Batch Items Update (Payslip storage)
        Schema::table('payroll_batch_items', function (Blueprint $table) {
            $table->string('payslip_path')->nullable()->after('statutory_breakdown');
        });

        // 5. Companies Update (Currency)
        Schema::table('companies', function (Blueprint $table) {
            $table->string('currency', 10)->default('INR')->after('email');
        });
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn('currency');
        });

        Schema::table('payroll_batch_items', function (Blueprint $table) {
            $table->dropColumn('payslip_path');
        });

        Schema::dropIfExists('professional_tax_slabs');
        Schema::dropIfExists('employee_variable_payments');
        Schema::dropIfExists('employee_loans');
    }
};
