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
        Schema::create('attendance_policies', function (Blueprint $table) {
            $table->id();

            /*
            |--------------------------------------------------------------------------
            | Ownership
            |--------------------------------------------------------------------------
            */

            // Main company user id
            $table->unsignedBigInteger('company_id');

            // Branch user id (optional)
            $table->unsignedBigInteger('branch_id')->nullable();

            $table->string('policy_name');

            /*
            |--------------------------------------------------------------------------
            | Late Rules
            |--------------------------------------------------------------------------
            */

            $table->integer('late_grace_minutes')->default(0);

            $table->integer('early_exit_grace_minutes')->default(0);

            $table->integer('late_allowed_count')->default(0);

            /*
            |--------------------------------------------------------------------------
            | Threshold Rules
            |--------------------------------------------------------------------------
            */

            $table->integer('halfday_after_minutes')->nullable();

            $table->integer('absent_after_minutes')->nullable();

            /*
            |--------------------------------------------------------------------------
            | Auto Actions
            |--------------------------------------------------------------------------
            */

            $table->boolean('auto_lop_enabled')->default(false);

            $table->boolean('auto_leave_deduction')->default(false);

            /*
            |--------------------------------------------------------------------------
            | Leave Mapping
            |--------------------------------------------------------------------------
            */

            $table->unsignedBigInteger('deduct_leave_type_id')->nullable();

            /*
            |--------------------------------------------------------------------------
            | Effective Dates
            |--------------------------------------------------------------------------
            */

            $table->date('effective_from')->nullable();

            $table->date('effective_to')->nullable();

            $table->boolean('status')->default(true);

            /*
            |--------------------------------------------------------------------------
            | Audit
            |--------------------------------------------------------------------------
            */

            $table->unsignedBigInteger('created_by')->nullable();

            $table->unsignedBigInteger('updated_by')->nullable();

            $table->timestamps();

            /*
            |--------------------------------------------------------------------------
            | Indexes
            |--------------------------------------------------------------------------
            */

            $table->index('company_id');

            $table->index('branch_id');

            $table->index('status');

            /*
            |--------------------------------------------------------------------------
            | Foreign Keys
            |--------------------------------------------------------------------------
            */

            $table->foreign('company_id')
                ->references('id')
                ->on('users')
                ->onDelete('cascade');

            $table->foreign('branch_id')
                ->references('id')
                ->on('users')
                ->nullOnDelete();

            $table->foreign('created_by')
                ->references('id')
                ->on('users')
                ->nullOnDelete();

            $table->foreign('updated_by')
                ->references('id')
                ->on('users')
                ->nullOnDelete();

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('attendance_policies');
    }
};