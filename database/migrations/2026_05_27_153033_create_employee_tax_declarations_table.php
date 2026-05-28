<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('employee_tax_declarations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('employee_id');
            $table->enum('income_type', ['pgbp', 'house_property', 'capital_gains', 'other_income']);
            $table->string('income_subtype')->nullable();
            $table->text('description')->nullable();
            $table->decimal('declared_amount', 15, 2)->default(0.00);
            $table->decimal('approved_amount', 15, 2)->default(0.00);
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
        Schema::dropIfExists('employee_tax_declarations');
    }
};
