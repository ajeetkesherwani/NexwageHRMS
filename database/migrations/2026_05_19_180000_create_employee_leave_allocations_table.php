<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('employee_leave_allocations')) {
            return;
        }

        Schema::create('employee_leave_allocations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('employee_id');
            $table->unsignedBigInteger('leave_type_id');
            $table->decimal('allocation_amount', 8, 2)->default(0);
            $table->decimal('remaining_leave', 8, 2)->default(0);
            $table->timestamps();

            $table->unique(['employee_id', 'leave_type_id'], 'employee_leave_allocations_unique');
            $table->index('employee_id');
            $table->index('leave_type_id');

            $table->foreign('employee_id')
                ->references('id')
                ->on('employees')
                ->onDelete('cascade');

            $table->foreign('leave_type_id')
                ->references('id')
                ->on('leave_types')
                ->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_leave_allocations');
    }
};
