<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('companies', 'lop_days_basis')) {
            Schema::table('companies', function (Blueprint $table) {
                $table->string('lop_days_basis', 20)
                    ->default('month_days')
                    ->after('overtime_min_minutes');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('companies', 'lop_days_basis')) {
            Schema::table('companies', function (Blueprint $table) {
                $table->dropColumn('lop_days_basis');
            });
        }
    }
};
