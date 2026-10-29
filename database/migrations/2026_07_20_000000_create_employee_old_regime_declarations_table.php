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
        Schema::create('employee_old_regime_declarations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('employee_id');
            $table->string('section');
            $table->string('description')->nullable();
            $table->string('document_number')->nullable();
            $table->string('pran_number')->nullable();
            $table->string('user_type')->nullable();
            $table->string('disease_name')->nullable();
            $table->decimal('amount', 15, 2)->default(0.00);
            $table->decimal('approved_amount', 15, 2)->default(0.00);
            $table->string('attachment')->nullable();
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
        Schema::dropIfExists('employee_old_regime_declarations');
    }
};
