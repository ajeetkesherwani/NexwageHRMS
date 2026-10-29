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
            $table->string('donee_name')->nullable();
            $table->string('donee_address')->nullable();
            $table->string('donee_city')->nullable();
            $table->string('donee_pin')->nullable();
            $table->string('donee_state')->nullable();
            $table->decimal('donation_other_mode', 15, 2)->nullable();
            $table->decimal('donation_cash', 15, 2)->nullable();
            $table->string('pan_of_donee')->nullable();
            $table->string('transaction_reference_number')->nullable();
            $table->string('ifsc_code')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('employee_old_regime_declarations', function (Blueprint $table) {
            $table->dropColumn([
                'donee_name',
                'donee_address',
                'donee_city',
                'donee_pin',
                'donee_state',
                'donation_other_mode',
                'donation_cash',
                'pan_of_donee',
                'transaction_reference_number',
                'ifsc_code',
            ]);
        });
    }
};
