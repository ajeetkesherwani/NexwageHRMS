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
        Schema::create('sub_branch', function (Blueprint $table) {
            $table->id();
            // Foreign Key
            $table->unsignedBigInteger('company_id');

            // Basic Info
            $table->string('branch_code')->unique();
            $table->string('branch_name'); // fixed typo from "brnach_name"
            $table->string('state');
            $table->text('address')->nullable();

            // Compliance Fields
            $table->string('gstin', 15)->nullable();
            $table->string('pf_code')->nullable();
            $table->string('esi_code')->nullable();
            $table->string('pf_registration')->nullable();
            $table->string('tan_number')->nullable();

            // Contact Info
            $table->string('phone')->nullable();
            $table->string('email')->nullable();

            // Attendance Control
            $table->integer('attendance_radius')->default(0); // in meters

            // Status
            $table->boolean('is_active')->default(true);

            $table->timestamps();

            // Foreign Key Constraint
            $table->foreign('company_id')
                  ->references('id')
                  ->on('companies')
                  ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sub_branch');
    }
};
