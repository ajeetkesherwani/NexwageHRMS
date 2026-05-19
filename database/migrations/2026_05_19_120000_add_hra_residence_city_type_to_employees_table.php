<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('employees') && ! Schema::hasColumn('employees', 'hra_residence_city_type')) {
            Schema::table('employees', function (Blueprint $table) {
                $table->string('hra_residence_city_type', 20)->default('non_metro')->after('professional_tax_state');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('employees') && Schema::hasColumn('employees', 'hra_residence_city_type')) {
            Schema::table('employees', function (Blueprint $table) {
                $table->dropColumn('hra_residence_city_type');
            });
        }
    }
};
