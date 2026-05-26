<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('employees')) {
            return;
        }

        Schema::table('employees', function (Blueprint $table) {
            if (! Schema::hasColumn('employees', 'pf_enabled')) {
                $table->boolean('pf_enabled')->default(true)->after('uan_number');
            }
            if (! Schema::hasColumn('employees', 'esi_enabled')) {
                $table->boolean('esi_enabled')->default(true)->after('pf_enabled');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('employees')) {
            return;
        }

        Schema::table('employees', function (Blueprint $table) {
            $drops = array_filter([
                Schema::hasColumn('employees', 'esi_enabled') ? 'esi_enabled' : null,
                Schema::hasColumn('employees', 'pf_enabled') ? 'pf_enabled' : null,
            ]);
            if ($drops !== []) {
                $table->dropColumn($drops);
            }
        });
    }
};
