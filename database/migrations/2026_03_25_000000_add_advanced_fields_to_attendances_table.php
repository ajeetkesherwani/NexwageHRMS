<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddAdvancedFieldsToAttendancesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->boolean('is_leave_override')->default(false)->after('clock_out');
            $table->boolean('is_off_day')->default(false)->after('is_leave_override');
            $table->boolean('worked_on_leave')->default(false)->after('is_off_day');
            $table->decimal('overtime_hours', 5, 2)->default(0)->after('worked_on_leave');
            $table->enum('overtime_status', ['pending', 'approved', 'rejected'])->nullable()->after('overtime_hours');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->dropColumn([
                'is_leave_override',
                'is_off_day',
                'worked_on_leave',
                'overtime_hours',
                'overtime_status'
            ]);
        });
    }
}
