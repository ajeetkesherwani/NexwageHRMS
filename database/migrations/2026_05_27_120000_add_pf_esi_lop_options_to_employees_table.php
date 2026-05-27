<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            if (! Schema::hasColumn('employees', 'pf_wage_basis')) {
                $table->string('pf_wage_basis', 32)
                    ->default('statutory_ceiling')
                    ->after('pf_enabled');
            }
            if (! Schema::hasColumn('employees', 'pf_deduct_lop')) {
                $table->boolean('pf_deduct_lop')->default(false)->after('pf_wage_basis');
            }
            if (! Schema::hasColumn('employees', 'esi_deduct_lop')) {
                $table->boolean('esi_deduct_lop')->default(false)->after('esi_enabled');
            }
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $cols = ['pf_wage_basis', 'pf_deduct_lop', 'esi_deduct_lop'];
            foreach ($cols as $col) {
                if (Schema::hasColumn('employees', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
