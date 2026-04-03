<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up()
    {
        Schema::table('employees', function (Blueprint $table) {

            // Statutory Fields
            $table->string('esic_number')->nullable()->after('basic_salary');
            $table->string('pf_number')->nullable()->after('esic_number');
            $table->string('uan_number')->nullable()->after('pf_number');
            $table->string('pan_number', 20)->nullable()->after('uan_number');
            $table->string('aadhaar_number', 20)->nullable()->after('pan_number');

            // Tax Related
            $table->enum('tax_regime', ['old', 'new'])->default('new')->after('aadhaar_number');
            $table->string('professional_tax_state')->nullable()->after('tax_regime');
        });
    }

    public function down()
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropColumn([
                'esic_number',
                'pf_number',
                'uan_number',
                'pan_number',
                'aadhaar_number',
                'tax_regime',
                'professional_tax_state',
            ]);
        });
    }
};
