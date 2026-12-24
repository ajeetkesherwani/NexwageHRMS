<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('announcements', 'attachment')) {
            Schema::table('announcements', function (Blueprint $table) {
                $table->string('attachment')->nullable()->after('description');
            });
        }
        if (!Schema::hasColumn('policies', 'attachment')) {
            Schema::table('policies', function (Blueprint $table) {
                $table->string('attachment')->nullable()->after('description');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('announcements', 'attachment')) {
            Schema::table('announcements', function (Blueprint $table) {
                $table->dropColumn('attachment');
            });
        }
        if (Schema::hasColumn('policies', 'attachment')) {
            Schema::table('policies', function (Blueprint $table) {
                $table->dropColumn('attachment');
            });
        }
    }
};
