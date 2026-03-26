<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_leave_balances', function (Blueprint $table) {

            $table->id();

            // روابط (Foreign Keys)
            $table->unsignedBigInteger('employee_id');
            $table->unsignedBigInteger('leave_type_id');

            // Year tracking
            $table->year('year');

            // Leave balances
            $table->decimal('opening_balance', 5, 2)->default(0);
            $table->decimal('used', 5, 2)->default(0);
            $table->decimal('remaining', 5, 2)->default(0);

            $table->timestamps();

            // Indexes
            $table->index(['employee_id', 'leave_type_id', 'year']);

            // Unique constraint (VERY IMPORTANT)
            $table->unique(['employee_id', 'leave_type_id', 'year'], 'emp_leave_unique');

            // Foreign keys (optional but recommended)
            $table->foreign('employee_id')
                  ->references('id')->on('employees')
                  ->onDelete('cascade');

            $table->foreign('leave_type_id')
                  ->references('id')->on('leave_types')
                  ->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_leave_balances');
    }
};