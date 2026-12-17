<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['departments', 'designations', 'announcements', 'policies'] as $tableName) {
            if (Schema::hasTable($tableName) && !Schema::hasColumn($tableName, 'createdById')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->unsignedBigInteger('createdById')->nullable()->after('company_id');
                });
            }
        }
    }

    public function down(): void
    {
        foreach (['departments', 'designations', 'announcements', 'policies'] as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'createdById')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropColumn('createdById');
                });
            }
        }
    }
};
