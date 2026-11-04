<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('company_perquisite_definitions')
            && ! Schema::hasColumn('company_perquisite_definitions', 'meta')) {
            Schema::table('company_perquisite_definitions', function (Blueprint $table) {
                // Rule settings for "As per IT rule chart" perquisites (accommodation / vehicle).
                $table->json('meta')->nullable()->after('exempt_limit');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('company_perquisite_definitions', 'meta')) {
            Schema::table('company_perquisite_definitions', function (Blueprint $table) {
                $table->dropColumn('meta');
            });
        }
    }
};
