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
        Schema::table('employees', function (Blueprint $table) {
            $table->text('encrypted_pan_number')->nullable();
            $table->text('encrypted_aadhaar_number')->nullable();
            $table->text('encrypted_uan_number')->nullable();
            $table->text('encrypted_pf_number')->nullable();
            $table->text('encrypted_esic_number')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropColumn([
                'encrypted_pan_number',
                'encrypted_aadhaar_number',
                'encrypted_uan_number',
                'encrypted_pf_number',
                'encrypted_esic_number',
            ]);
        });
    }
};
