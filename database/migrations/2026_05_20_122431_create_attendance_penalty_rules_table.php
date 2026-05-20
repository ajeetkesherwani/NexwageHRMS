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
        Schema::create('attendance_penalty_rules', function (Blueprint $table) {

            $table->id();

            $table->unsignedBigInteger('attendance_policy_id');

            /*
            |--------------------------------------------------------------------------
            | Event Type
            |--------------------------------------------------------------------------
            */

            $table->enum('event_type', [
                'late',
                'early_exit',
                'short_hours'
            ]);

            /*
            |--------------------------------------------------------------------------
            | Rule Threshold
            |--------------------------------------------------------------------------
            */

            $table->integer('threshold');

            /*
            |--------------------------------------------------------------------------
            | Penalty Action
            |--------------------------------------------------------------------------
            */

            $table->enum('penalty_mode', [
                'leave',
                'lop',
                'warning'
            ]);

            /*
            |--------------------------------------------------------------------------
            | Deduction Value
            |--------------------------------------------------------------------------
            */

            $table->decimal('penalty_value', 5, 2)->default(0);

            /*
            |--------------------------------------------------------------------------
            | Leave Mapping
            |--------------------------------------------------------------------------
            */

            $table->unsignedBigInteger('leave_type_id')->nullable();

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
            | Foreign Keys
            |--------------------------------------------------------------------------
            */

            $table->foreign('attendance_policy_id')
                ->references('id')
                ->on('attendance_policies')
                ->onDelete('cascade');

            $table->foreign('leave_type_id')
                ->references('id')
                ->on('leave_types')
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
        Schema::dropIfExists('attendance_penalty_rules');
    }
};