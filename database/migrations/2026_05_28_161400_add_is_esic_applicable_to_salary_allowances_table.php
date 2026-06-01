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
        Schema::table('salary_allowances', function (Blueprint $table) {
            $table->boolean('is_esic_applicable')->default(false);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('salary_allowances', function (Blueprint $table) {
            $table->dropColumn('is_esic_applicable');
        });
    }
};
