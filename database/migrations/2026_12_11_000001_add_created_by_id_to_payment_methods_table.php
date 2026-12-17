<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('payment_methods') && !Schema::hasColumn('payment_methods', 'createdById')) {
            Schema::table('payment_methods', function (Blueprint $table) {
                $table->unsignedBigInteger('createdById')->nullable()->after('company_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('payment_methods') && Schema::hasColumn('payment_methods', 'createdById')) {
            Schema::table('payment_methods', function (Blueprint $table) {
                $table->dropColumn('createdById');
            });
        }
    }
};
