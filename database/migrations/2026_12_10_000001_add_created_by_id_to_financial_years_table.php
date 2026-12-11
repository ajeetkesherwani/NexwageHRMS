<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('financial_years') && !Schema::hasColumn('financial_years', 'createdById')) {
            Schema::table('financial_years', function (Blueprint $table) {
                $table->unsignedBigInteger('createdById')->nullable()->after('company_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('financial_years') && Schema::hasColumn('financial_years', 'createdById')) {
            Schema::table('financial_years', function (Blueprint $table) {
                $table->dropColumn('createdById');
            });
        }
    }
};
