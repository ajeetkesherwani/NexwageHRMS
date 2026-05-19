<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('salary_basics')) {
            return;
        }

        Schema::table('salary_basics', function (Blueprint $table) {
            if (! Schema::hasColumn('salary_basics', 'ctc')) {
                $table->decimal('ctc', 14, 2)->nullable()->after('payslip_type');
            }
            if (! Schema::hasColumn('salary_basics', 'hra_city_type')) {
                $table->string('hra_city_type', 20)->nullable()->after('ctc');
            }
        });

        DB::table('salary_basics')->whereNull('hra_city_type')->update(['hra_city_type' => 'non_metro']);
    }

    public function down(): void
    {
        if (! Schema::hasTable('salary_basics')) {
            return;
        }

        Schema::table('salary_basics', function (Blueprint $table) {
            foreach (['ctc', 'hra_city_type'] as $col) {
                if (Schema::hasColumn('salary_basics', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
