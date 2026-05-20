<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('company_perquisite_definitions')) {
            return;
        }

        $companies = DB::table('companies')->pluck('id');
        $now = now();

        $defaults = [
            ['code' => 'BONUS', 'name' => 'Bonus', 'category' => 'other', 'fixed_amount' => 0],
            ['code' => 'ARREAR', 'name' => 'Arrear', 'category' => 'other', 'fixed_amount' => 0],
            ['code' => 'LEAVE_DEDUCTION', 'name' => 'Leave Deduction', 'category' => 'other', 'fixed_amount' => 0],
            ['code' => 'OT_EARNING', 'name' => 'OT Earning Component', 'category' => 'other', 'fixed_amount' => 0],
            ['code' => 'COMMISSION', 'name' => 'Commission', 'category' => 'other', 'fixed_amount' => 0],
        ];

        foreach ($companies as $companyId) {
            foreach ($defaults as $row) {
                DB::table('company_perquisite_definitions')->updateOrInsert(
                    ['company_id' => $companyId, 'code' => $row['code']],
                    [
                        'name' => $row['name'],
                        'category' => $row['category'],
                        'valuation_method' => 'fixed',
                        'payment_frequency' => 'monthly',
                        'fixed_amount' => $row['fixed_amount'],
                        'taxable_new_regime' => true,
                        'taxable_old_regime' => true,
                        'show_on_payslip' => true,
                        'is_active' => true,
                        'updated_at' => $now,
                        'created_at' => $now,
                    ]
                );
            }
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('company_perquisite_definitions')) {
            return;
        }

        DB::table('company_perquisite_definitions')
            ->whereIn('code', ['BONUS', 'ARREAR', 'LEAVE_DEDUCTION', 'OT_EARNING', 'COMMISSION'])
            ->delete();
    }
};
