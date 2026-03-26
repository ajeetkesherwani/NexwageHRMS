<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {

            if (!Schema::hasColumn('companies', 'gstin')) {
                $table->string('gstin', 15)->nullable()->after('location_id');
            }
        
            if (!Schema::hasColumn('companies', 'pf_code')) {
                $table->string('pf_code')->nullable();
            }
        
            if (!Schema::hasColumn('companies', 'esi_code')) {
                $table->string('esi_code')->nullable();
            }
        
            if (!Schema::hasColumn('companies', 'pf_registration')) {
                $table->string('pf_registration')->nullable();
            }
        
            if (!Schema::hasColumn('companies', 'tan_number')) {
                $table->string('tan_number')->nullable();
            }
        
            if (!Schema::hasColumn('companies', 'attendance_radius')) {
                $table->integer('attendance_radius')->default(0);
            }
        
            // Skip is_active if already exists
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {

            $table->dropColumn([
                'gstin',
                'pf_code',
                'esi_code',
                'pf_registration',
                'tan_number',
                'attendance_radius',
                'is_active',
            ]);

        });
    }
};
