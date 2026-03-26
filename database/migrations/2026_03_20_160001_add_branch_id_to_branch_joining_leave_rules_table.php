<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('branch_joining_leave_rules', function (Blueprint $table) {
            if (! Schema::hasColumn('branch_joining_leave_rules', 'branch_id')) {
                $table->unsignedBigInteger('branch_id')->nullable()->after('company_id');
                $table->foreign('branch_id', 'bjlr_branch_id_foreign')
                    ->references('id')
                    ->on('sub_branch')
                    ->nullOnDelete();
                $table->index(['company_id', 'branch_id'], 'bjlr_company_branch_idx');
            }
        });
    }

    public function down(): void
    {
        Schema::table('branch_joining_leave_rules', function (Blueprint $table) {
            if (Schema::hasColumn('branch_joining_leave_rules', 'branch_id')) {
                $table->dropForeign('bjlr_branch_id_foreign');
                $table->dropIndex('bjlr_company_branch_idx');
                $table->dropColumn('branch_id');
            }
        });
    }
};
