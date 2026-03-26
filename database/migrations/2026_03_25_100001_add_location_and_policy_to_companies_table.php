<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddLocationAndPolicyToCompaniesTable extends Migration
{
    public function up()
    {
        Schema::table('companies', function (Blueprint $table) {
            // Office geo-coordinates
            $table->decimal('office_latitude', 10, 7)->nullable()->after('attendance_radius');
            $table->decimal('office_longitude', 10, 7)->nullable()->after('office_latitude');
            // Attendance radius in meters (default 200m)
            if (!Schema::hasColumn('companies', 'attendance_radius')) {
                $table->integer('attendance_radius')->default(200)->after('office_longitude');
            }
            // Per-company configurable policies
            $table->boolean('allow_outside_location')->default(true)->after('attendance_radius');
            $table->boolean('allow_work_on_leave')->default(true)->after('allow_outside_location');
            $table->boolean('auto_cancel_leave_if_worked')->default(false)->after('allow_work_on_leave');
            $table->integer('overtime_min_minutes')->default(30)->after('auto_cancel_leave_if_worked');
        });
    }

    public function down()
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn([
                'office_latitude', 'office_longitude',
                'allow_outside_location', 'allow_work_on_leave',
                'auto_cancel_leave_if_worked', 'overtime_min_minutes',
            ]);
        });
    }
}
