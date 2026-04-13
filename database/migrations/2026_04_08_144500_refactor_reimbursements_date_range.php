<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('reimbursements', function (Blueprint $table) {
            $table->date('start_date')->nullable()->after('category_id');
            $table->date('end_date')->nullable()->after('start_date');
        });

        // Copy existing data from expense_date to start_date and end_date
        DB::table('reimbursements')->update([
            'start_date' => DB::raw('expense_date'),
            'end_date' => DB::raw('expense_date')
        ]);

        Schema::table('reimbursements', function (Blueprint $table) {
            $table->dropColumn('expense_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('reimbursements', function (Blueprint $table) {
            $table->date('expense_date')->nullable()->after('category_id');
        });

        // Restore expense_date from start_date
        DB::table('reimbursements')->update([
            'expense_date' => DB::raw('start_date')
        ]);

        Schema::table('reimbursements', function (Blueprint $table) {
            $table->dropColumn(['start_date', 'end_date']);
        });
    }
};
