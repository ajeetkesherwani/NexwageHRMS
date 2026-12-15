<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\SalaryComponent;
use Illuminate\Database\Seeder;

class AllowanceMasterSeeder extends Seeder
{
    /**
     * Seed common allowance master components for a specific company or all active companies.
     */
    public function run(?int $companyId = null): void
    {
        $companyIds = $companyId
            ? [$companyId]
            : Company::where('is_active', 1)->pluck('id')->all();

        foreach ($companyIds as $cid) {
            self::seedForCompany((int) $cid);
        }
    }

    public static function seedForCompany(int $companyId): void
    {
        $allowances = [
            [
                'name' => 'House Rent Allowance (HRA)',
                'code' => 'HRA',
                'type' => 'earning',
                'category' => 'allowance',
                'calculation_type' => 'percentage',
                'calculation_base' => 'basic',
                'default_value' => 40,
                'payment_frequency' => 'monthly',
                'is_taxable' => true,
                'is_statutory' => false,
                'is_active' => true,
                'description' => 'Standard House Rent Allowance',
            ],
            [
                'name' => 'Conveyance Allowance',
                'code' => 'CONV',
                'type' => 'earning',
                'category' => 'allowance',
                'calculation_type' => 'fixed',
                'calculation_base' => null,
                'default_value' => 1600,
                'payment_frequency' => 'monthly',
                'is_taxable' => true,
                'is_statutory' => false,
                'is_active' => true,
                'description' => 'Monthly commute / conveyance allowance',
            ],
            [
                'name' => 'Medical Allowance',
                'code' => 'MED',
                'type' => 'earning',
                'category' => 'allowance',
                'calculation_type' => 'fixed',
                'calculation_base' => null,
                'default_value' => 1250,
                'payment_frequency' => 'monthly',
                'is_taxable' => true,
                'is_statutory' => false,
                'is_active' => true,
                'description' => 'Monthly medical allowance',
            ],
            [
                'name' => 'Special Allowance',
                'code' => 'SPECIAL',
                'type' => 'earning',
                'category' => 'allowance',
                'calculation_type' => 'fixed',
                'calculation_base' => null,
                'default_value' => 0,
                'payment_frequency' => 'monthly',
                'is_taxable' => true,
                'is_statutory' => false,
                'is_active' => true,
                'description' => 'Balancing / special allowance',
            ],
            [
                'name' => 'Meal / Food Allowance',
                'code' => 'MEAL',
                'type' => 'earning',
                'category' => 'allowance',
                'calculation_type' => 'fixed',
                'calculation_base' => null,
                'default_value' => 2200,
                'payment_frequency' => 'monthly',
                'is_taxable' => false,
                'exempt_limit' => 2200,
                'is_statutory' => false,
                'is_active' => true,
                'description' => 'Tax-exempt meal / food voucher allowance',
            ],
            [
                'name' => 'Leave Travel Allowance (LTA)',
                'code' => 'LTA',
                'type' => 'earning',
                'category' => 'allowance',
                'calculation_type' => 'fixed',
                'calculation_base' => null,
                'default_value' => 0,
                'payment_frequency' => 'annual',
                'is_taxable' => false,
                'is_statutory' => false,
                'is_active' => true,
                'description' => 'Annual Leave Travel Allowance',
            ],
            [
                'name' => 'Telephone & Internet Allowance',
                'code' => 'TELECOM',
                'type' => 'earning',
                'category' => 'allowance',
                'calculation_type' => 'fixed',
                'calculation_base' => null,
                'default_value' => 1000,
                'payment_frequency' => 'monthly',
                'is_taxable' => false,
                'is_statutory' => false,
                'is_active' => true,
                'description' => 'Mobile and internet reimbursement allowance',
            ],
            [
                'name' => 'Children Education Allowance',
                'code' => 'CEA',
                'type' => 'earning',
                'category' => 'allowance',
                'calculation_type' => 'fixed',
                'calculation_base' => null,
                'default_value' => 200,
                'payment_frequency' => 'monthly',
                'is_taxable' => false,
                'exempt_limit' => 2400,
                'is_statutory' => false,
                'is_active' => true,
                'description' => 'Children education allowance (up to 2 children)',
            ],
            [
                'name' => 'Uniform Allowance',
                'code' => 'UNIFORM',
                'type' => 'earning',
                'category' => 'allowance',
                'calculation_type' => 'fixed',
                'calculation_base' => null,
                'default_value' => 0,
                'payment_frequency' => 'monthly',
                'is_taxable' => false,
                'is_statutory' => false,
                'is_active' => true,
                'description' => 'Work uniform allowance',
            ],
            [
                'name' => 'Books & Periodicals Allowance',
                'code' => 'BOOKS',
                'type' => 'earning',
                'category' => 'allowance',
                'calculation_type' => 'fixed',
                'calculation_base' => null,
                'default_value' => 0,
                'payment_frequency' => 'monthly',
                'is_taxable' => false,
                'is_statutory' => false,
                'is_active' => true,
                'description' => 'Professional books and periodicals allowance',
            ],
        ];

        foreach ($allowances as $item) {
            SalaryComponent::updateOrCreate(
                ['company_id' => $companyId, 'code' => $item['code']],
                $item + ['company_id' => $companyId]
            );
        }
    }
}
