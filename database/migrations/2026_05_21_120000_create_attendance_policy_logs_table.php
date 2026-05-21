<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_policy_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('employee_id');
            $table->unsignedBigInteger('company_id');
            $table->unsignedBigInteger('attendance_policy_id')->nullable();
            $table->unsignedBigInteger('attendance_id')->nullable();
            $table->unsignedBigInteger('leave_type_id')->nullable();
            $table->date('action_date');
            $table->string('attendance_status', 32);
            $table->string('action_type', 32);
            $table->decimal('days', 5, 2)->default(0);
            $table->decimal('leave_balance_before', 8, 2)->nullable();
            $table->decimal('leave_balance_after', 8, 2)->nullable();
            $table->text('remarks')->nullable();
            $table->boolean('included_in_payroll')->default(false);
            $table->string('payroll_month_year', 15)->nullable();
            $table->timestamps();

            $table->index(['employee_id', 'action_date']);
            $table->index(['employee_id', 'included_in_payroll']);
            $table->foreign('employee_id')->references('id')->on('employees')->cascadeOnDelete();
            $table->foreign('company_id')->references('id')->on('companies')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_policy_logs');
    }
};
