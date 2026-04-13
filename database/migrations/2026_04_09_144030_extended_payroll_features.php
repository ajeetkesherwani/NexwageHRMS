<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. ESI Contribution Period & Reversal fields in Payroll Batches
        Schema::table('payroll_batches', function (Blueprint $table) {
            if (!Schema::hasColumn('payroll_batches', 'esi_contribution_period_start')) {
                $table->date('esi_contribution_period_start')->nullable()->after('processing_date');
            }
            if (!Schema::hasColumn('payroll_batches', 'esi_contribution_period_end')) {
                $table->date('esi_contribution_period_end')->nullable()->after('esi_contribution_period_start');
            }
            if (!Schema::hasColumn('payroll_batches', 'reversed_at')) {
                $table->timestamp('reversed_at')->nullable()->after('status');
            }
            if (!Schema::hasColumn('payroll_batches', 'reversed_by')) {
                $table->unsignedBigInteger('reversed_by')->nullable()->after('reversed_at');
            }
        });

        // 2. Leave Encashment tracking in Employees
        Schema::table('employees', function (Blueprint $table) {
            if (!Schema::hasColumn('employees', 'encashable_leave_balance')) {
                $table->decimal('encashable_leave_balance', 10, 2)->default(0)->after('basic_salary');
            }
        });

        // 3. Final Settlements Table
        if (!Schema::hasTable('final_settlements')) {
            Schema::create('final_settlements', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id');
                $table->unsignedBigInteger('employee_id');
                $table->date('last_working_date');
                $table->decimal('unpaid_salary', 15, 2)->default(0);
                $table->decimal('leave_encashment', 15, 2)->default(0);
                $table->decimal('gratuity_amount', 15, 2)->default(0);
                $table->decimal('notice_period_deduction', 15, 2)->default(0);
                $table->decimal('other_deductions', 15, 2)->default(0);
                $table->decimal('net_settlement', 15, 2)->default(0);
                $table->enum('status', ['draft', 'processed', 'paid'])->default('draft');
                $table->text('remarks')->nullable();
                $table->timestamps();

                $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');
                $table->foreign('employee_id')->references('id')->on('employees')->onDelete('cascade');
            });
        }

        // 4. Form 16 Records tracking
        if (!Schema::hasTable('form16_records')) {
            Schema::create('form16_records', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id');
                $table->unsignedBigInteger('employee_id');
                $table->unsignedBigInteger('financial_year_id');
                $table->string('file_path');
                $table->decimal('total_taxable_income', 15, 2);
                $table->decimal('total_tax_deducted', 15, 2);
                $table->timestamps();

                $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');
                $table->foreign('employee_id')->references('id')->on('employees')->onDelete('cascade');
                $table->foreign('financial_year_id')->references('id')->on('financial_years')->onDelete('cascade');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('form16_records');
        Schema::dropIfExists('final_settlements');
        
        Schema::table('employees', function (Blueprint $table) {
            $table->dropColumn('encashable_leave_balance');
        });

        Schema::table('payroll_batches', function (Blueprint $table) {
            $table->dropColumn(['esi_contribution_period_start', 'esi_contribution_period_end', 'reversed_at', 'reversed_by']);
        });
    }
};
