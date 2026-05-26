<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    // public function up(): void
    // {
    //     Schema::table('leaves', function (Blueprint $table) {
    //         $table->boolean('is_half_day')->default(false)->after('end_date');
    //     });
    // }
    public function up(): void
    {
        if (!Schema::hasColumn('leaves', 'is_half_day')) {

            Schema::table('leaves', function (Blueprint $table) {
                $table->boolean('is_half_day')
                      ->default(false)
                      ->after('end_date');
            });

        }
    }


    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('leaves', function (Blueprint $table) {
            $table->dropColumn('is_half_day');
        });
    }
};
