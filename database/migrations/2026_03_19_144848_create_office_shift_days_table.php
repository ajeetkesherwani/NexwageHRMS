<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('office_shift_days', function (Blueprint $table) {
            $table->id();
            $table->foreignId('office_shift_id')
                  ->constrained('office_shifts')
                  ->onDelete('cascade');

            $table->tinyInteger('day_of_week'); // 0 = Sunday, 1 = Monday ...
            $table->time('in_time')->nullable();
            $table->time('out_time')->nullable();
            $table->boolean('is_off')->default(false);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('office_shift_days');
    }
};