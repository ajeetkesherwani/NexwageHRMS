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
        Schema::create('shift_week_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shift_id')
                    ->constrained('office_shifts')
                    ->cascadeOnDelete();

            $table->tinyInteger('day_of_week'); // 0–6
            $table->tinyInteger('week_of_month'); // 1–5
            $table->boolean('is_off')->default(true);

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('shift_week_rules');
    }
};
