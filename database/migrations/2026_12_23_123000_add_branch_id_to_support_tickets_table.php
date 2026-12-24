<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('support_tickets', 'branch_id')) {
            Schema::table('support_tickets', function (Blueprint $table) {
                $table->unsignedBigInteger('branch_id')->nullable()->after('company_id')->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('support_tickets', 'branch_id')) {
            Schema::table('support_tickets', function (Blueprint $table) {
                $table->dropColumn('branch_id');
            });
        }
    }
};
