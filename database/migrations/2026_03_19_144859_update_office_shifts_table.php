<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('office_shifts', function (Blueprint $table) {
            $table->dropColumn([
                'monday_in','monday_out',
                'tuesday_in','tuesday_out',
                'wednesday_in','wednesday_out',
                'thursday_in','thursday_out',
                'friday_in','friday_out',
                'saturday_in','saturday_out',
                'sunday_in','sunday_out'
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('office_shifts', function (Blueprint $table) {
            // rollback if needed
            $table->time('monday_in')->nullable();
            $table->time('monday_out')->nullable();
            $table->time('tuesday_in')->nullable();
            $table->time('tuesday_out')->nullable();
            $table->time('wednesday_in')->nullable();
            $table->time('wednesday_out')->nullable();
            $table->time('thursday_in')->nullable();
            $table->time('thursday_out')->nullable();
            $table->time('friday_in')->nullable();
            $table->time('friday_out')->nullable();
            $table->time('saturday_in')->nullable();
            $table->time('saturday_out')->nullable();
            $table->time('sunday_in')->nullable();
            $table->time('sunday_out')->nullable();
        });
    }
};
