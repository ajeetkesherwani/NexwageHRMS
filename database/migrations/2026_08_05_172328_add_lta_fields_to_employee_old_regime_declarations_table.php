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
            $table->decimal('lta_excess_fair_amount', 15, 2)->nullable();
            $table->decimal('lta_excess_frequency_amount', 15, 2)->nullable();
            $table->decimal('lta_recovered_amount', 15, 2)->nullable();
            $table->decimal('lta_exempt_amount', 15, 2)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('employee_old_regime_declarations', function (Blueprint $table) {
            $table->dropColumn([
                'lta_excess_fair_amount',
                'lta_excess_frequency_amount',
                'lta_recovered_amount',
                'lta_exempt_amount',
            ]);
        });
    }
};
