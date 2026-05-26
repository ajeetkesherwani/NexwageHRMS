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
        Schema::create('attendance_policy_ot_rules', function (Blueprint $table) {
            $table->id();

            // Relationship
            $table->foreignId('attendance_policy_id')
                ->constrained('attendance_policies')
                ->cascadeOnDelete();

            // OT Basic
            $table->boolean('ot_enabled')->default(false);

            $table->enum('ot_calculation_type', [
                'after_shift',
                'daily_hours',
                'weekly_hours',
                'holiday',
                'weekend',
            ])->default('after_shift');

            // OT Trigger
            $table->integer('ot_start_after_minutes')
                ->nullable()
                ->comment('OT starts after X minutes');

            $table->integer('minimum_ot_minutes')
                ->default(30)
                ->comment('Minimum OT required to count');

            $table->integer('round_off_minutes')
                ->default(30)
                ->comment('Round off OT in minutes');

            // Multipliers
            $table->decimal('normal_ot_multiplier', 5, 2)
                ->default(1.50);

            $table->decimal('holiday_ot_multiplier', 5, 2)
                ->default(2.00);

            $table->decimal('weekend_ot_multiplier', 5, 2)
                ->default(2.00);

            $table->decimal('night_ot_multiplier', 5, 2)
                ->nullable();

            // Limits
            $table->integer('max_ot_per_day')
                ->nullable()
                ->comment('Max OT allowed per day in minutes');

            $table->integer('max_ot_per_month')
                ->nullable()
                ->comment('Max OT allowed per month in minutes');

            // Approval
            $table->boolean('requires_approval')
                ->default(true);

            $table->boolean('auto_approve')
                ->default(false);

            // Payroll
            $table->boolean('include_in_payroll')
                ->default(true);

            // Effective Dates
            $table->date('effective_from')->nullable();

            $table->date('effective_to')->nullable();

            // Status
            $table->boolean('status')->default(true);

            // Audit
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('attendance_policy_ot_rules');
    }
};