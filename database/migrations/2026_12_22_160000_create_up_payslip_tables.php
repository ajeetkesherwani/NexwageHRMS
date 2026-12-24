<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('up_payslip_companies', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->index();
            $table->string('name');
            $table->text('address')->nullable();
            $table->string('logo_path')->nullable();
            $table->string('pf_code', 50)->nullable();
            $table->string('esi_code', 50)->nullable();
            $table->string('state', 10)->default('UP');
            $table->string('form_type', 60)->default('Form IX (Uttar Pradesh)');
            $table->boolean('pf_on_actual_wages')->default(false);
            $table->timestamps();
        });

        Schema::create('up_payslip_employees', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('employee_code', 50);
            $table->string('name');
            $table->string('father_spouse_name')->nullable();
            $table->string('designation')->nullable();
            $table->string('department')->nullable();
            $table->date('date_of_joining')->nullable();
            $table->string('pan', 20)->nullable();
            $table->string('uan', 20)->nullable();
            $table->string('pf_number', 50)->nullable();
            $table->string('esi_number', 30)->nullable();
            $table->string('bank_name')->nullable();
            $table->string('account_number', 50)->nullable();
            $table->boolean('is_disabled')->default(false);
            $table->boolean('is_eps_eligible')->default(true);
            $table->boolean('pf_on_actual_wages')->default(false);
            $table->string('esi_covered_period', 20)->nullable(); // e.g. 2026-H1 or 2026-H2
            $table->decimal('basic_rate', 12, 2)->default(0);
            $table->decimal('da_rate', 12, 2)->default(0);
            $table->decimal('hra_rate', 12, 2)->default(0);
            $table->decimal('conveyance_rate', 12, 2)->default(0);
            $table->decimal('special_allowance_rate', 12, 2)->default(0);
            $table->timestamps();

            $table->unique(['company_id', 'employee_code']);
        });

        Schema::create('up_payslip_entries', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->index();
            $table->unsignedBigInteger('employee_id')->index();
            $table->string('wage_period', 7)->index(); // YYYY-MM
            $table->date('pay_date');
            $table->unsignedTinyInteger('days_in_month')->default(30);
            $table->decimal('paid_days', 5, 2)->default(30);
            $table->decimal('lop_days', 5, 2)->default(0);
            $table->decimal('overtime_hours', 6, 2)->default(0);

            // Earnings
            $table->decimal('basic', 12, 2)->default(0);
            $table->decimal('da', 12, 2)->default(0);
            $table->decimal('hra', 12, 2)->default(0);
            $table->decimal('conveyance', 12, 2)->default(0);
            $table->decimal('special_allowance', 12, 2)->default(0);
            $table->decimal('overtime_amount', 12, 2)->default(0);
            $table->decimal('bonus', 12, 2)->default(0);
            $table->decimal('arrears', 12, 2)->default(0);
            $table->decimal('reimbursements', 12, 2)->default(0);

            // Manual / Statutory Deductions
            $table->decimal('pf_employee', 12, 2)->default(0);
            $table->decimal('vpf', 12, 2)->default(0);
            $table->decimal('esi_employee', 12, 2)->default(0);
            $table->decimal('tds', 12, 2)->default(0);
            $table->decimal('professional_tax', 12, 2)->default(0);
            $table->decimal('labour_welfare_fund', 12, 2)->default(0);
            $table->decimal('loan_advance', 12, 2)->default(0);
            $table->decimal('other_deductions', 12, 2)->default(0);

            // Employer Contributions (not deducted from net pay)
            $table->decimal('pf_employer_epf', 12, 2)->default(0);
            $table->decimal('pf_employer_eps', 12, 2)->default(0);
            $table->decimal('pf_employer_edli', 12, 2)->default(0);
            $table->decimal('esi_employer', 12, 2)->default(0);

            // Computed Totals
            $table->decimal('code_wages', 12, 2)->default(0);
            $table->decimal('gross_earnings', 12, 2)->default(0);
            $table->decimal('total_deductions', 12, 2)->default(0);
            $table->decimal('net_pay', 12, 2)->default(0);
            $table->boolean('show_signature_block')->default(false);
            $table->timestamps();

            $table->unique(['employee_id', 'wage_period']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('up_payslip_entries');
        Schema::dropIfExists('up_payslip_employees');
        Schema::dropIfExists('up_payslip_companies');
    }
};
