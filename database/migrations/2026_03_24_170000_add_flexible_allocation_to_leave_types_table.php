<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('leave_types', function (Blueprint $table) {
            if (!Schema::hasColumn('leave_types', 'allocation_day')) {
                $table->integer('allocation_day')->nullable()->after('allocation_frequency');
            }
            if (!Schema::hasColumn('leave_types', 'allocation_month')) {
                $table->integer('allocation_month')->nullable()->after('allocation_day');
            }
            if (!Schema::hasColumn('leave_types', 'allocation_offset_days')) {
                $table->integer('allocation_offset_days')->default(0)->nullable()->after('allocation_month');
            }
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('leave_types', function (Blueprint $table) {
            try {
                $table->dropColumn(['allocation_day', 'allocation_month', 'allocation_offset_days']);
            } catch(\Exception $e) {}
        });
    }
};
