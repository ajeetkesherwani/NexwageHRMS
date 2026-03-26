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
            // we do not need to add company_id if it already exists in leave_types. But let's verify if not then add it
            if (!Schema::hasColumn('leave_types', 'company_id')) {
                $table->unsignedBigInteger('company_id')->nullable()->after('id');
            }
            // check foreign key, we can drop and recreate the foreign key if desired, but Laravel expects table name.
            // A try catch can be used to add the key
        });

        Schema::table('leave_types', function (Blueprint $table) {
            if (!Schema::hasColumn('leave_types', 'allocation_frequency')) {
                $table->enum('allocation_frequency', ['onboarding', 'monthly', 'quarterly', 'yearly'])->default('yearly')->after('company_id');
            }
            if (!Schema::hasColumn('leave_types', 'allocation_value')) {
                $table->decimal('allocation_value', 8, 2)->default(0)->after('allocation_frequency');
            }
            if (!Schema::hasColumn('leave_types', 'pro_rata_applicable')) {
                $table->boolean('pro_rata_applicable')->default(false)->after('allocation_value');
            }
        });
        
        // Handling foreign key safely (in case it exists and we need to modify it, or just add it if missing)
        try {
            Schema::table('leave_types', function (Blueprint $table) {
                 $table->dropForeign(['company_id']);
            });
        } catch (\Exception $e) { }

        try {
            Schema::table('leave_types', function (Blueprint $table) {
                 $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');
            });
        } catch (\Exception $e) { }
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
                $table->dropForeign(['company_id']);
                $table->dropColumn(['allocation_frequency', 'allocation_value', 'pro_rata_applicable']);
            } catch(\Exception $e) {}
        });
    }
};
