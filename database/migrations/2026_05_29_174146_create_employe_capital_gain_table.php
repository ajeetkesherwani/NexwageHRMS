<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('employee_capital_gains', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id');
            $table->unsignedBigInteger('employee_id');
            $table->string('financial_year');
            $table->string('type');
            $table->decimal('amount', 15, 2);
            $table->string('status')->default('pending');
            $table->timestamps();
        });

        Schema::create('employee_house_property', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id');
            $table->unsignedBigInteger('employee_id');
            $table->string('financial_year');
            $table->string('property_type');
            $table->decimal('gross_rent', 15, 2)->default(0);
            $table->decimal('municipal_taxes', 15, 2)->default(0);
            $table->decimal('loan_interest', 15, 2)->default(0);
            $table->string('status')->default('pending');
            $table->timestamps();
        });

        Schema::create('employee_other_income', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id');
            $table->unsignedBigInteger('employee_id');
            $table->string('financial_year');
            $table->string('income_type');
            $table->decimal('amount', 15, 2);
            $table->string('status')->default('pending');
            $table->timestamps();
        });

        Schema::create('employee_previous_employer_tax', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id');
            $table->unsignedBigInteger('employee_id');
            $table->string('financial_year');
            $table->decimal('gross_salary', 15, 2)->default(0);
            $table->decimal('exemptions', 15, 2)->default(0);
            $table->decimal('tds_deducted', 15, 2)->default(0);
            $table->decimal('professional_tax', 15, 2)->default(0);
            $table->string('status')->default('pending');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_previous_employer_tax');
        Schema::dropIfExists('employee_other_income');
        Schema::dropIfExists('employee_house_property');
        Schema::dropIfExists('employee_capital_gains');
    }
};