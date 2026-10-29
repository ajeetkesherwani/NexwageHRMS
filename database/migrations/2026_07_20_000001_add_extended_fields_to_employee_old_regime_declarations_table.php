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
        Schema::table('employee_old_regime_declarations', function (Blueprint $table) {
            // 80D
            $table->decimal('premium_self_amount', 15, 2)->nullable();
            $table->decimal('premium_parent_amount', 15, 2)->nullable();
            $table->decimal('checkup_self_amount', 15, 2)->nullable();
            $table->decimal('checkup_parent_amount', 15, 2)->nullable();
            $table->decimal('medical_exp_self_amount', 15, 2)->nullable();
            $table->decimal('medical_exp_parent_amount', 15, 2)->nullable();
            $table->boolean('is_senior_citizen')->default(false);
            $table->boolean('is_family_senior_citizen')->default(false);

            // 80DD
            $table->string('nature_of_disability')->nullable();
            $table->string('type_of_disability')->nullable();
            $table->string('dependent_type')->nullable();
            $table->string('dependent_pan')->nullable();
            $table->string('dependent_aadhar')->nullable();
            $table->date('form_10ia_date')->nullable();
            $table->string('form_10ia_ack_no')->nullable();
            $table->string('udid_number')->nullable();

            // 80E
            $table->string('loan_from')->nullable();
            $table->string('loan_account_no')->nullable();
            $table->date('loan_date')->nullable();
            $table->decimal('total_loan_amount', 15, 2)->nullable();
            $table->decimal('loan_outstanding_amount', 15, 2)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('employee_old_regime_declarations', function (Blueprint $table) {
            $table->dropColumn([
                'premium_self_amount',
                'premium_parent_amount',
                'checkup_self_amount',
                'checkup_parent_amount',
                'medical_exp_self_amount',
                'medical_exp_parent_amount',
                'is_senior_citizen',
                'is_family_senior_citizen',
                'nature_of_disability',
                'type_of_disability',
                'dependent_type',
                'dependent_pan',
                'dependent_aadhar',
                'form_10ia_date',
                'form_10ia_ack_no',
                'udid_number',
                'loan_from',
                'loan_account_no',
                'loan_date',
                'total_loan_amount',
                'loan_outstanding_amount',
            ]);
        });
    }
};
