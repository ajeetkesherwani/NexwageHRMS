<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('salary_basics') && ! Schema::hasColumn('salary_basics', 'hra_amount')) {
            Schema::table('salary_basics', function (Blueprint $table) {
                $table->decimal('hra_amount', 14, 2)->nullable()->after('basic_salary');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('salary_basics') && Schema::hasColumn('salary_basics', 'hra_amount')) {
            Schema::table('salary_basics', function (Blueprint $table) {
                $table->dropColumn('hra_amount');
            });
        }
    }
};
