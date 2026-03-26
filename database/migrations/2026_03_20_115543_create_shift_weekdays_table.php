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
        Schema::create('shift_weekdays', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shift_id')
                    ->constrained('office_shifts')
                    ->cascadeOnDelete();

            $table->tinyInteger('day_of_week'); // 0=Sun, 6=Sat
            $table->time('in_time')->nullable();
            $table->time('out_time')->nullable();
            $table->boolean('is_off')->default(false);

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('shift_weekdays');
    }
};
