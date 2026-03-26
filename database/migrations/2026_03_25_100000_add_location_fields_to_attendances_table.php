<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddLocationFieldsToAttendancesTable extends Migration
{
    public function up()
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->decimal('latitude_in', 10, 7)->nullable()->after('clock_in');
            $table->decimal('longitude_in', 10, 7)->nullable()->after('latitude_in');
            $table->decimal('latitude_out', 10, 7)->nullable()->after('clock_out');
            $table->decimal('longitude_out', 10, 7)->nullable()->after('latitude_out');
            $table->boolean('is_outside_location')->default(false)->after('longitude_out');
            $table->string('device_id')->nullable()->after('is_outside_location');
            $table->string('clock_in_ip')->nullable()->change(); // may already exist
        });
    }

    public function down()
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->dropColumn([
                'latitude_in', 'longitude_in',
                'latitude_out', 'longitude_out',
                'is_outside_location', 'device_id',
            ]);
        });
    }
}
