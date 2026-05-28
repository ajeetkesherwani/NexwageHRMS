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
        Schema::create('employee_previous_employer_incomes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('employee_id');
            $table->string('company_name');
            $table->date('start_date');
            $table->date('end_date');
            $table->decimal('gross_salary', 15, 2)->default(0.00);
            $table->decimal('deductions', 15, 2)->default(0.00);
            $table->decimal('exemptions', 15, 2)->default(0.00);
            $table->decimal('professional_tax', 15, 2)->default(0.00);
            $table->decimal('tds_deducted', 15, 2)->default(0.00);
            $table->text('remarks')->nullable();
            $table->string('document_path')->nullable();
            $table->enum('status', ['draft', 'pending', 'approved', 'rejected'])->default('pending');
            $table->text('hr_remark')->nullable();
            $table->timestamps();

            $table->foreign('employee_id')->references('id')->on('employees')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('employee_previous_employer_incomes');
    }
};
