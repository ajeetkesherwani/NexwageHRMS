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
        Schema::create('tax_regime_slabs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->string('regime'); // 'old' or 'new'
            $table->string('financial_year'); // e.g. '2024-2025'
            $table->decimal('min_amount', 15, 2);
            $table->decimal('max_amount', 15, 2)->nullable();
            $table->decimal('tax_rate', 5, 2);
            $table->string('gender')->default('all');
            $table->timestamps();
        });

        Schema::create('tax_special_rates', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->string('financial_year'); // e.g. '2024-2025'
            $table->string('income_type'); // e.g. 'stcg_111a', 'ltcg_112a', 'lottery', 'crypto'
            $table->decimal('tax_rate', 5, 2);
            $table->timestamps();
        });

        Schema::create('tax_surcharges', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->string('regime');
            $table->string('financial_year');
            $table->decimal('min_amount', 15, 2);
            $table->decimal('max_amount', 15, 2)->nullable();
            $table->decimal('surcharge_rate', 5, 2);
            $table->timestamps();
        });

        Schema::create('tax_cess', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->string('financial_year');
            $table->decimal('cess_rate', 5, 2)->default(4.00); // 4% Health and Education Cess
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tax_cess');
        Schema::dropIfExists('tax_surcharges');
        Schema::dropIfExists('tax_special_rates');
        Schema::dropIfExists('tax_regime_slabs');
    }
};
