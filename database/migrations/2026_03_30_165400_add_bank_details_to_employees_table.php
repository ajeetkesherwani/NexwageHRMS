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
            $table->string('bank_name')->nullable()->after('professional_tax_state');
            $table->string('account_number')->nullable()->after('bank_name');
            $table->string('ifsc_code')->nullable()->after('account_number');
            $table->string('branch_name')->nullable()->after('ifsc_code');
            $table->string('account_type')->nullable()->after('branch_name'); // Savings/Current
        });
    }
 
    public function down()
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropColumn(['bank_name', 'account_number', 'ifsc_code', 'branch_name', 'account_type']);
        });
    }
};
