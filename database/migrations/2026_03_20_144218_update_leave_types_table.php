<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leave_types', function (Blueprint $table) {

            $table->string('leave_code', 20)->nullable();

            $table->decimal('max_per_month', 5, 2)->nullable();

            // Accrual
            $table->boolean('is_accrual_based')->default(false);
            $table->decimal('accrual_per_month', 5, 2)->nullable();

            // Carry forward
            $table->boolean('carry_forward_allowed')->default(false);
            $table->decimal('max_carry_forward', 5, 2)->nullable();

            // Paid / unpaid
            $table->boolean('is_paid')->default(true);
            $table->boolean('allow_exceed')->default(false);

            // Rules
            $table->boolean('requires_approval')->default(true);
            $table->boolean('allow_half_day')->default(true);
            $table->integer('max_consecutive_days')->nullable();

            // Eligibility
            $table->enum('applicable_gender', ['male', 'female', 'all'])
                  ->default('all');

            // System flags
            $table->boolean('is_system_generated')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('leave_types', function (Blueprint $table) {

            $table->dropColumn([
                'leave_code',
                'max_per_month',
                'is_accrual_based',
                'accrual_per_month',
                'carry_forward_allowed',
                'max_carry_forward',
                'is_paid',
                'allow_exceed',
                'requires_approval',
                'allow_half_day',
                'max_consecutive_days',
                'applicable_gender',
                'is_system_generated'
            ]);
        });
    }
};