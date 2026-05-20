<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('company_perquisite_definitions')) {
            return;
        }

        DB::table('company_perquisite_definitions')
            ->whereIn('code', ['BONUS', 'ARREAR', 'LEAVE_DEDUCTION', 'OT_EARNING', 'COMMISSION'])
            ->delete();
    }

    public function down(): void
    {
        // No-op intentionally.
    }
};
