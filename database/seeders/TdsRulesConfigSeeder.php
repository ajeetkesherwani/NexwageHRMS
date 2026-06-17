<?php

namespace Database\Seeders;

use App\Models\TdsRulesConfig;
use App\Services\Payroll\TaxConfig;
use Illuminate\Database\Seeder;

class TdsRulesConfigSeeder extends Seeder
{
    /**
     * Seed all FY 2025-26 India payroll tax rules for a given company.
     * Call from tenant provisioning or via: php artisan payroll:seed-tax-rules {company_id}
     */
    public function run(int $companyId = 1, string $fy = '2025-26'): void
    {
        $effectiveFrom = '2025-04-01';
        $effectiveTo   = '2026-03-31';

        $rules = $this->rules($fy, $effectiveFrom, $effectiveTo);

        foreach ($rules as $rule) {
            TdsRulesConfig::updateOrCreate(
                [
                    'company_id'     => $companyId,
                    'financial_year' => $fy,
                    'rule_key'       => $rule['rule_key'],
                ],
                array_merge($rule, ['company_id' => $companyId, 'financial_year' => $fy])
            );
        }

        TaxConfig::forget($companyId, $fy);
    }

    private function rules(string $fy, string $from, string $to): array
    {
        return [
            // ── Standard Deduction ────────────────────────────────────────────
            ['rule_group' => 'standard_deduction', 'rule_key' => 'new_regime',         'value' => '75000.0000', 'unit' => 'INR', 'description' => 'Standard deduction new regime FY25-26',   'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'standard_deduction', 'rule_key' => 'old_regime',         'value' => '50000.0000', 'unit' => 'INR', 'description' => 'Standard deduction old regime',             'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],

            // ── Cess ──────────────────────────────────────────────────────────
            ['rule_group' => 'cess',               'rule_key' => 'health_education_pct','value' => '4.0000',    'unit' => 'PCT', 'description' => 'Health & Education Cess 4%',                 'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],

            // ── 87A Rebate ────────────────────────────────────────────────────
            ['rule_group' => 'rebate_87a',         'rule_key' => 'new_income_limit',   'value' => '1200000.0000','unit' => 'INR', 'description' => '87A rebate income limit new regime',         'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'rebate_87a',         'rule_key' => 'new_rebate_amount',  'value' => '60000.0000', 'unit' => 'INR', 'description' => '87A rebate amount new regime',               'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'rebate_87a',         'rule_key' => 'old_income_limit',   'value' => '500000.0000','unit' => 'INR', 'description' => '87A rebate income limit old regime',         'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'rebate_87a',         'rule_key' => 'old_rebate_amount',  'value' => '12500.0000', 'unit' => 'INR', 'description' => '87A rebate amount old regime',               'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],

            // ── New Regime Tax Slabs ──────────────────────────────────────────
            // Slab format: new_slab_N_from / new_slab_N_to / new_slab_N_pct
            ['rule_group' => 'tax_slab_new',       'rule_key' => 'slab_1_from',        'value' => '0.0000',     'unit' => 'INR', 'description' => 'New slab 1 from',                            'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'tax_slab_new',       'rule_key' => 'slab_1_to',          'value' => '400000.0000','unit' => 'INR', 'description' => 'New slab 1 to',                              'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'tax_slab_new',       'rule_key' => 'slab_1_pct',         'value' => '0.0000',     'unit' => 'PCT', 'description' => 'New slab 1 rate 0%',                         'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'tax_slab_new',       'rule_key' => 'slab_2_from',        'value' => '400001.0000','unit' => 'INR', 'description' => 'New slab 2 from',                            'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'tax_slab_new',       'rule_key' => 'slab_2_to',          'value' => '800000.0000','unit' => 'INR', 'description' => 'New slab 2 to',                              'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'tax_slab_new',       'rule_key' => 'slab_2_pct',         'value' => '5.0000',     'unit' => 'PCT', 'description' => 'New slab 2 rate 5%',                         'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'tax_slab_new',       'rule_key' => 'slab_3_from',        'value' => '800001.0000','unit' => 'INR', 'description' => 'New slab 3 from',                            'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'tax_slab_new',       'rule_key' => 'slab_3_to',          'value' => '1200000.0000','unit' => 'INR','description' => 'New slab 3 to',                             'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'tax_slab_new',       'rule_key' => 'slab_3_pct',         'value' => '10.0000',    'unit' => 'PCT', 'description' => 'New slab 3 rate 10%',                        'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'tax_slab_new',       'rule_key' => 'slab_4_from',        'value' => '1200001.0000','unit' => 'INR','description' => 'New slab 4 from',                           'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'tax_slab_new',       'rule_key' => 'slab_4_to',          'value' => '1600000.0000','unit' => 'INR','description' => 'New slab 4 to',                             'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'tax_slab_new',       'rule_key' => 'slab_4_pct',         'value' => '15.0000',    'unit' => 'PCT', 'description' => 'New slab 4 rate 15%',                        'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'tax_slab_new',       'rule_key' => 'slab_5_from',        'value' => '1600001.0000','unit' => 'INR','description' => 'New slab 5 from',                           'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'tax_slab_new',       'rule_key' => 'slab_5_to',          'value' => '2000000.0000','unit' => 'INR','description' => 'New slab 5 to',                             'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'tax_slab_new',       'rule_key' => 'slab_5_pct',         'value' => '20.0000',    'unit' => 'PCT', 'description' => 'New slab 5 rate 20%',                        'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'tax_slab_new',       'rule_key' => 'slab_6_from',        'value' => '2000001.0000','unit' => 'INR','description' => 'New slab 6 from',                           'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'tax_slab_new',       'rule_key' => 'slab_6_to',          'value' => '2400000.0000','unit' => 'INR','description' => 'New slab 6 to',                             'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'tax_slab_new',       'rule_key' => 'slab_6_pct',         'value' => '25.0000',    'unit' => 'PCT', 'description' => 'New slab 6 rate 25%',                        'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'tax_slab_new',       'rule_key' => 'slab_7_from',        'value' => '2400001.0000','unit' => 'INR','description' => 'New slab 7 from',                           'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'tax_slab_new',       'rule_key' => 'slab_7_to',          'value' => '0.0000',     'unit' => 'INR', 'description' => 'New slab 7 to (no ceiling = 0)',             'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'tax_slab_new',       'rule_key' => 'slab_7_pct',         'value' => '30.0000',    'unit' => 'PCT', 'description' => 'New slab 7 rate 30%',                        'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],

            // ── Old Regime Tax Slabs ──────────────────────────────────────────
            ['rule_group' => 'tax_slab_old',       'rule_key' => 'slab_1_from',        'value' => '0.0000',     'unit' => 'INR', 'description' => 'Old slab 1 from',                            'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'tax_slab_old',       'rule_key' => 'slab_1_to',          'value' => '250000.0000','unit' => 'INR', 'description' => 'Old slab 1 to',                              'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'tax_slab_old',       'rule_key' => 'slab_1_pct',         'value' => '0.0000',     'unit' => 'PCT', 'description' => 'Old slab 1 rate 0%',                         'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'tax_slab_old',       'rule_key' => 'slab_2_from',        'value' => '250001.0000','unit' => 'INR', 'description' => 'Old slab 2 from',                            'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'tax_slab_old',       'rule_key' => 'slab_2_to',          'value' => '500000.0000','unit' => 'INR', 'description' => 'Old slab 2 to',                              'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'tax_slab_old',       'rule_key' => 'slab_2_pct',         'value' => '5.0000',     'unit' => 'PCT', 'description' => 'Old slab 2 rate 5%',                         'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'tax_slab_old',       'rule_key' => 'slab_3_from',        'value' => '500001.0000','unit' => 'INR', 'description' => 'Old slab 3 from',                            'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'tax_slab_old',       'rule_key' => 'slab_3_to',          'value' => '1000000.0000','unit' => 'INR','description' => 'Old slab 3 to',                             'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'tax_slab_old',       'rule_key' => 'slab_3_pct',         'value' => '20.0000',    'unit' => 'PCT', 'description' => 'Old slab 3 rate 20%',                        'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'tax_slab_old',       'rule_key' => 'slab_4_from',        'value' => '1000001.0000','unit' => 'INR','description' => 'Old slab 4 from',                           'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'tax_slab_old',       'rule_key' => 'slab_4_to',          'value' => '0.0000',     'unit' => 'INR', 'description' => 'Old slab 4 to (no ceiling = 0)',             'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'tax_slab_old',       'rule_key' => 'slab_4_pct',         'value' => '30.0000',    'unit' => 'PCT', 'description' => 'Old slab 4 rate 30%',                        'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],

            // ── Surcharge (New Regime) ────────────────────────────────────────
            ['rule_group' => 'surcharge_new',      'rule_key' => 'slab_1_from',        'value' => '5000000.0000',  'unit' => 'INR', 'description' => 'Surcharge new slab 1 from',              'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'surcharge_new',      'rule_key' => 'slab_1_to',          'value' => '10000000.0000', 'unit' => 'INR', 'description' => 'Surcharge new slab 1 to',                'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'surcharge_new',      'rule_key' => 'slab_1_pct',         'value' => '10.0000',       'unit' => 'PCT', 'description' => 'Surcharge new 10%',                      'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'surcharge_new',      'rule_key' => 'slab_2_from',        'value' => '10000001.0000', 'unit' => 'INR', 'description' => 'Surcharge new slab 2 from',              'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'surcharge_new',      'rule_key' => 'slab_2_to',          'value' => '20000000.0000', 'unit' => 'INR', 'description' => 'Surcharge new slab 2 to',                'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'surcharge_new',      'rule_key' => 'slab_2_pct',         'value' => '15.0000',       'unit' => 'PCT', 'description' => 'Surcharge new 15%',                      'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'surcharge_new',      'rule_key' => 'slab_3_from',        'value' => '20000001.0000', 'unit' => 'INR', 'description' => 'Surcharge new slab 3 from',              'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'surcharge_new',      'rule_key' => 'slab_3_to',          'value' => '0.0000',        'unit' => 'INR', 'description' => 'Surcharge new slab 3 to (no ceiling)',   'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'surcharge_new',      'rule_key' => 'slab_3_pct',         'value' => '25.0000',       'unit' => 'PCT', 'description' => 'Surcharge new 25% (capped per LTCG rules)','effective_from' => $from, 'effective_to' => $to, 'is_active' => true],

            // ── Surcharge (Old Regime) ────────────────────────────────────────
            ['rule_group' => 'surcharge_old',      'rule_key' => 'slab_1_from',        'value' => '5000000.0000',  'unit' => 'INR', 'description' => 'Surcharge old slab 1 from',              'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'surcharge_old',      'rule_key' => 'slab_1_to',          'value' => '10000000.0000', 'unit' => 'INR', 'description' => 'Surcharge old slab 1 to',                'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'surcharge_old',      'rule_key' => 'slab_1_pct',         'value' => '10.0000',       'unit' => 'PCT', 'description' => 'Surcharge old 10%',                      'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'surcharge_old',      'rule_key' => 'slab_2_from',        'value' => '10000001.0000', 'unit' => 'INR', 'description' => 'Surcharge old slab 2 from',              'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'surcharge_old',      'rule_key' => 'slab_2_to',          'value' => '20000000.0000', 'unit' => 'INR', 'description' => 'Surcharge old slab 2 to',                'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'surcharge_old',      'rule_key' => 'slab_2_pct',         'value' => '15.0000',       'unit' => 'PCT', 'description' => 'Surcharge old 15%',                      'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'surcharge_old',      'rule_key' => 'slab_3_from',        'value' => '20000001.0000', 'unit' => 'INR', 'description' => 'Surcharge old slab 3 from',              'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'surcharge_old',      'rule_key' => 'slab_3_to',          'value' => '50000000.0000', 'unit' => 'INR', 'description' => 'Surcharge old slab 3 to',                'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'surcharge_old',      'rule_key' => 'slab_3_pct',         'value' => '25.0000',       'unit' => 'PCT', 'description' => 'Surcharge old 25%',                      'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'surcharge_old',      'rule_key' => 'slab_4_from',        'value' => '50000001.0000', 'unit' => 'INR', 'description' => 'Surcharge old slab 4 from',              'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'surcharge_old',      'rule_key' => 'slab_4_to',          'value' => '0.0000',        'unit' => 'INR', 'description' => 'Surcharge old slab 4 to (no ceiling)',   'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'surcharge_old',      'rule_key' => 'slab_4_pct',         'value' => '37.0000',       'unit' => 'PCT', 'description' => 'Surcharge old 37%',                      'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],

            // ── HRA ───────────────────────────────────────────────────────────
            ['rule_group' => 'hra',                'rule_key' => 'metro_pct',           'value' => '50.0000',    'unit' => 'PCT', 'description' => 'HRA exemption metro cities 50%',            'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'hra',                'rule_key' => 'non_metro_pct',       'value' => '40.0000',    'unit' => 'PCT', 'description' => 'HRA exemption non-metro 40%',               'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'hra',                'rule_key' => 'basic_deduction_pct', 'value' => '10.0000',    'unit' => 'PCT', 'description' => 'HRA: 10% of basic to deduct from rent paid','effective_from' => $from, 'effective_to' => $to, 'is_active' => true],

            // ── Chapter VI-A Deductions ───────────────────────────────────────
            ['rule_group' => 'deduction_80c',      'rule_key' => 'limit',              'value' => '150000.0000','unit' => 'INR', 'description' => '80C deduction limit',                       'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'deduction_80ccd1b',  'rule_key' => 'limit',              'value' => '50000.0000', 'unit' => 'INR', 'description' => '80CCD(1B) NPS additional deduction',         'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'deduction_80d',      'rule_key' => 'self_family_limit',  'value' => '25000.0000', 'unit' => 'INR', 'description' => '80D self+family health premium limit',       'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'deduction_80d',      'rule_key' => 'senior_limit',       'value' => '50000.0000', 'unit' => 'INR', 'description' => '80D senior citizen health premium limit',    'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'deduction_80d',      'rule_key' => 'preventive_limit',   'value' => '5000.0000',  'unit' => 'INR', 'description' => '80D preventive health checkup limit',        'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'deduction_80dd',     'rule_key' => 'normal_limit',       'value' => '75000.0000', 'unit' => 'INR', 'description' => '80DD normal disability limit',               'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'deduction_80dd',     'rule_key' => 'severe_limit',       'value' => '125000.0000','unit' => 'INR', 'description' => '80DD severe disability limit',              'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'deduction_80u',      'rule_key' => 'normal_limit',       'value' => '75000.0000', 'unit' => 'INR', 'description' => '80U normal disability limit',                'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'deduction_80u',      'rule_key' => 'severe_limit',       'value' => '125000.0000','unit' => 'INR', 'description' => '80U severe disability limit',               'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'deduction_80e',      'rule_key' => 'limit',              'value' => '0.0000',     'unit' => 'INR', 'description' => '80E education loan interest (no limit, 0=unlimited)', 'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'deduction_80eea',    'rule_key' => 'limit',              'value' => '150000.0000','unit' => 'INR', 'description' => '80EEA first-time home buyers additional interest', 'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'deduction_24b',      'rule_key' => 'self_occupied_limit','value' => '200000.0000','unit' => 'INR', 'description' => '24(b) home loan interest self-occupied',     'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'deduction_80tta',    'rule_key' => 'limit',              'value' => '10000.0000', 'unit' => 'INR', 'description' => '80TTA savings bank interest limit',          'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'deduction_80ttb',    'rule_key' => 'limit',              'value' => '50000.0000', 'unit' => 'INR', 'description' => '80TTB senior citizen interest limit',        'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'deduction_80g',      'rule_key' => 'qualifying_limit_pct','value' => '10.0000',  'unit' => 'PCT', 'description' => '80G qualifying limit 10% of adjusted GTI',   'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],

            // ── Provident Fund (PF) ───────────────────────────────────────────
            ['rule_group' => 'pf',                 'rule_key' => 'employee_pct',       'value' => '12.0000',    'unit' => 'PCT', 'description' => 'Employee PF contribution 12%',               'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'pf',                 'rule_key' => 'employer_pct',       'value' => '12.0000',    'unit' => 'PCT', 'description' => 'Employer PF contribution 12%',               'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'pf',                 'rule_key' => 'wage_ceiling',       'value' => '15000.0000', 'unit' => 'INR', 'description' => 'PF statutory wage ceiling',                  'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'pf',                 'rule_key' => 'eps_employer_pct',   'value' => '8.3300',     'unit' => 'PCT', 'description' => 'Employer EPS contribution (out of 12%)',      'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'pf',                 'rule_key' => 'epf_employer_pct',   'value' => '3.6700',     'unit' => 'PCT', 'description' => 'Employer EPF contribution (out of 12%)',      'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'pf',                 'rule_key' => 'edli_pct',           'value' => '0.5000',     'unit' => 'PCT', 'description' => 'EDLI insurance contribution',                 'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'pf',                 'rule_key' => 'admin_charges_pct',  'value' => '0.5000',     'unit' => 'PCT', 'description' => 'PF admin charges',                           'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],

            // ── ESIC ──────────────────────────────────────────────────────────
            ['rule_group' => 'esic',               'rule_key' => 'employee_pct',       'value' => '0.7500',     'unit' => 'PCT', 'description' => 'Employee ESIC contribution 0.75%',           'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'esic',               'rule_key' => 'employer_pct',       'value' => '3.2500',     'unit' => 'PCT', 'description' => 'Employer ESIC contribution 3.25%',           'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'esic',               'rule_key' => 'wage_ceiling',       'value' => '21000.0000', 'unit' => 'INR', 'description' => 'ESIC applicability wage ceiling',            'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],

            // ── Gratuity ──────────────────────────────────────────────────────
            ['rule_group' => 'gratuity',           'rule_key' => 'rate_per_year',      'value' => '15.0000',    'unit' => 'PCT', 'description' => 'Gratuity: 15/26 days per year of service',   'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'gratuity',           'rule_key' => 'days_divisor',       'value' => '26.0000',    'unit' => 'DAYS','description' => 'Gratuity working days divisor',              'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'gratuity',           'rule_key' => 'max_exemption',      'value' => '2000000.0000','unit' => 'INR','description' => 'Gratuity max tax-exempt amount',             'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'gratuity',           'rule_key' => 'min_service_years',  'value' => '5.0000',     'unit' => 'YEARS','description' => 'Minimum service years for gratuity eligibility','effective_from' => $from, 'effective_to' => $to, 'is_active' => true],

            // ── Bonus (Payment of Bonus Act) ──────────────────────────────────
            ['rule_group' => 'bonus',              'rule_key' => 'min_pct',            'value' => '8.3300',     'unit' => 'PCT', 'description' => 'Minimum bonus 8.33% of wages',              'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'bonus',              'rule_key' => 'max_pct',            'value' => '20.0000',    'unit' => 'PCT', 'description' => 'Maximum bonus 20% of wages',                 'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'bonus',              'rule_key' => 'wage_ceiling',       'value' => '21000.0000', 'unit' => 'INR', 'description' => 'Bonus Act wage ceiling for eligibility',     'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'bonus',              'rule_key' => 'calculation_ceiling','value' => '7000.0000',  'unit' => 'INR', 'description' => 'Bonus calculation wage ceiling',             'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],

            // ── Leave Encashment ──────────────────────────────────────────────
            ['rule_group' => 'leave_encashment',   'rule_key' => 'max_exemption',      'value' => '300000.0000','unit' => 'INR', 'description' => 'Leave encashment max exemption (non-govt)',  'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],

            // ── Perquisites ───────────────────────────────────────────────────
            ['rule_group' => 'perquisites',        'rule_key' => 'car_below_1600cc_pct','value' => '1800.0000', 'unit' => 'INR', 'description' => 'Car perq value (company car <1600cc) per month', 'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'perquisites',        'rule_key' => 'car_above_1600cc_pct','value' => '2400.0000', 'unit' => 'INR', 'description' => 'Car perq value (company car >1600cc) per month', 'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'perquisites',        'rule_key' => 'driver_pct',         'value' => '900.0000',   'unit' => 'INR', 'description' => 'Driver perq value per month',                'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'perquisites',        'rule_key' => 'furnished_accom_pct','value' => '10.0000',    'unit' => 'PCT', 'description' => 'Furnished accommodation perq % of salary',   'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'perquisites',        'rule_key' => 'unfurnished_accom_pct','value' => '7.5000',   'unit' => 'PCT', 'description' => 'Unfurnished accommodation perq % of salary', 'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],

            // ── Children Education Allowance ──────────────────────────────────
            ['rule_group' => 'children_exemption', 'rule_key' => 'education_per_child_pm','value' => '100.0000','unit' => 'INR','description' => 'Children education allowance per child/month','effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'children_exemption', 'rule_key' => 'hostel_per_child_pm','value' => '300.0000',  'unit' => 'INR', 'description' => 'Children hostel allowance per child/month',  'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
            ['rule_group' => 'children_exemption', 'rule_key' => 'max_children',       'value' => '2.0000',    'unit' => 'OTHERS','description' => 'Max children eligible for exemption',      'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],

            // ── Professional Tax (default national — override per state) ──────
            ['rule_group' => 'professional_tax',   'rule_key' => 'annual_max',         'value' => '2500.0000',  'unit' => 'INR', 'description' => 'PT annual max deduction (national default)',  'effective_from' => $from, 'effective_to' => $to, 'is_active' => true],
        ];
    }
}
