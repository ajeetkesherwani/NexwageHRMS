<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users') && !Schema::hasColumn('users', 'userType')) {
            Schema::table('users', function (Blueprint $table) {
                $table->enum('userType', ['company', 'branch', 'employee', 'client', 'other'])
                    ->default('other')
                    ->after('role_users_id');
            });
        }

        if (Schema::hasTable('employees') && !Schema::hasColumn('employees', 'userType')) {
            Schema::table('employees', function (Blueprint $table) {
                $table->enum('userType', ['company', 'branch', 'employee', 'client', 'other'])
                    ->default('employee')
                    ->after('role_users_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'userType')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('userType');
            });
        }

        if (Schema::hasTable('employees') && Schema::hasColumn('employees', 'userType')) {
            Schema::table('employees', function (Blueprint $table) {
                $table->dropColumn('userType');
            });
        }
    }
};
