<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('salary_arrears')) {
            return;
        }

        Schema::table('salary_arrears', function (Blueprint $table) {
            if (! Schema::hasColumn('salary_arrears', 'arrear_type')) {
                $table->string('arrear_type', 20)->default('payment')->after('employee_id');
            }
            if (! Schema::hasColumn('salary_arrears', 'component')) {
                $table->string('component', 50)->nullable()->after('arrear_type');
            }
            if (! Schema::hasColumn('salary_arrears', 'from_month')) {
                $table->string('from_month', 20)->nullable()->after('component');
            }
            if (! Schema::hasColumn('salary_arrears', 'to_month')) {
                $table->string('to_month', 20)->nullable()->after('from_month');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('salary_arrears')) {
            return;
        }

        Schema::table('salary_arrears', function (Blueprint $table) {
            foreach (['arrear_type', 'component', 'from_month', 'to_month'] as $column) {
                if (Schema::hasColumn('salary_arrears', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
