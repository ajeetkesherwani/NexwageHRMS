<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tds_rules_config', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id');
            $table->string('financial_year', 10);
            $table->string('rule_group', 50);
            $table->string('rule_key', 100);
            $table->decimal('value', 14, 4);
            $table->string('unit', 20)->default('INR'); // INR, PCT, DAYS, MONTHS
            $table->text('description')->nullable();
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['company_id', 'financial_year', 'rule_key'], 'tds_rules_unique');
            $table->index(['company_id', 'financial_year', 'rule_group'], 'tds_rules_group_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tds_rules_config');
    }
};
