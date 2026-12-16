<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (!Schema::hasColumn('users', 'fcm_token')) {
                    $table->text('fcm_token')->nullable()->after('remember_token');
                }
                if (!Schema::hasColumn('users', 'device_id')) {
                    $table->string('device_id', 191)->nullable()->after('fcm_token');
                }
                if (!Schema::hasColumn('users', 'device_model')) {
                    $table->string('device_model', 191)->nullable()->after('device_id');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'fcm_token')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('fcm_token');
            });
        }
    }
};
