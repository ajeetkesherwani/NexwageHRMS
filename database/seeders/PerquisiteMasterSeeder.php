<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\CompanyPerquisiteDefinition;
use Illuminate\Database\Seeder;

class PerquisiteMasterSeeder extends Seeder
{
    /**
     * Seed common perquisite master definitions for a specific company or all active companies.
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
        $perquisites = [
            [
                'code' => 'CAR_PERK',
                'name' => 'Company Car Facility',
                'category' => 'transport',
                'valuation_method' => 'fixed',
                'fixed_amount' => 2400,
                'taxable_new_regime' => true,
                'taxable_old_regime' => true,
                'show_on_payslip' => false,
                'payslip_label' => 'Car Perquisite',
                'payment_frequency' => 'monthly',
                'is_active' => true,
            ],
            [
                'code' => 'RFA_ACCOM',
                'name' => 'Rent-Free Accommodation',
                'category' => 'accommodation',
                'valuation_method' => 'percentage',
                'percentage_base' => 'basic',
                'percentage_value' => 10,
                'taxable_new_regime' => true,
                'taxable_old_regime' => true,
                'show_on_payslip' => false,
                'payslip_label' => 'Rent-Free Accommodation',
                'payment_frequency' => 'monthly',
                'is_active' => true,
            ],
            [
                'code' => 'MEAL_COUPON',
                'name' => 'Meal Vouchers / Coupons',
                'category' => 'meal',
                'valuation_method' => 'fixed',
                'fixed_amount' => 2200,
                'taxable_new_regime' => true,
                'taxable_old_regime' => false,
                'exempt_limit' => 2200,
                'show_on_payslip' => true,
                'payslip_label' => 'Meal Vouchers',
                'payment_frequency' => 'monthly',
                'is_active' => true,
            ],
            [
                'code' => 'CLUB_MEMB',
                'name' => 'Club Membership',
                'category' => 'lifestyle',
                'valuation_method' => 'fixed',
                'fixed_amount' => 0,
                'taxable_new_regime' => true,
                'taxable_old_regime' => true,
                'show_on_payslip' => false,
                'payslip_label' => 'Club Membership',
                'payment_frequency' => 'annual',
                'is_active' => true,
            ],
            [
                'code' => 'GIFT_VOUCHER',
                'name' => 'Gift Voucher',
                'category' => 'gift',
                'valuation_method' => 'fixed',
                'fixed_amount' => 5000,
                'taxable_new_regime' => true,
                'taxable_old_regime' => false,
                'exempt_limit' => 5000,
                'show_on_payslip' => false,
                'payslip_label' => 'Gift Perquisite',
                'payment_frequency' => 'annual',
                'is_active' => true,
            ],
            [
                'code' => 'LOAN_INT',
                'name' => 'Interest-Free / Concessional Loan',
                'category' => 'loan',
                'valuation_method' => 'fixed',
                'fixed_amount' => 0,
                'taxable_new_regime' => true,
                'taxable_old_regime' => true,
                'show_on_payslip' => false,
                'payslip_label' => 'Loan Interest Perquisite',
                'payment_frequency' => 'monthly',
                'is_active' => true,
            ],
        ];

        foreach ($perquisites as $item) {
            CompanyPerquisiteDefinition::updateOrCreate(
                ['company_id' => $companyId, 'code' => $item['code']],
                $item + ['company_id' => $companyId]
            );
        }
    }
}
