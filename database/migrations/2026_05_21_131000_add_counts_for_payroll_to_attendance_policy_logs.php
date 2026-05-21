<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendance_policy_logs', function (Blueprint $table) {
            $table->boolean('counts_for_payroll')->default(false)->after('included_in_payroll');
        });
    }

    public function down(): void
    {
        Schema::table('attendance_policy_logs', function (Blueprint $table) {
            $table->dropColumn('counts_for_payroll');
        });
    }
};
