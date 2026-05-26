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
        Schema::table('salary_basics', function (Blueprint $table) {
            $table->decimal('total_primary_allowances', 10, 2)->nullable()->after('hra_amount');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('salary_basics', function (Blueprint $table) {
            $table->dropColumn('total_primary_allowances');
        });
    }
};
