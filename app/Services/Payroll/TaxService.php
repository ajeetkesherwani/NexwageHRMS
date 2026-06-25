<?php

namespace App\Services\Payroll;

class TaxService
{
    protected $taxConfig;

    public function __construct(TaxConfigurationService $taxConfig)
    {
        $this->taxConfig = $taxConfig;
    }

    /**
     * Calculate comprehensive tax and return detailed breakdown.
     */
    public function calculateTDS(
        $annualGross,
        $ytdTaxDeducted = 0,
        $remainingMonths = 12,
        $regime = 'new',
        $deductions80C = 0,
        $otherDeductions = 0,
        $specialIncomes = [], // e.g. ['stcg_111a' => 50000, 'ltcg_112a' => 100000]
        $companyId = null,
        $financialYear = '2024-2025',
        $dividendIncome = 0
    ) {
        if ($remainingMonths <= 0) {
            $remainingMonths = 1; // Prevent division by zero
        }

        // dump($annualGross, $regime, $deductions80C, $otherDeductions);
        $taxableIncome = $this->calculateTaxableIncome($annualGross, $regime, $deductions80C, $otherDeductions);
        
        \Log::debug('🎯 TAX CALCULATION STEP 1: TAXABLE INCOME', [
            'annual_gross' => $annualGross,
            'regime' => $regime,
            'deductions_80c' => $deductions80C,
            'other_deductions' => $otherDeductions,
            'standard_deduction' => ($regime === 'new' ? config('tax.new_regime.standard_deduction') : config('tax.old_regime.standard_deduction')),
            'taxable_income' => $taxableIncome,
        ]);
        
        $baseTax = $this->calculateSlabTax($taxableIncome, $regime, $companyId, $financialYear);
        
        \Log::debug('🎯 TAX CALCULATION STEP 2: BASE TAX (on slab income)', [
            'slab_taxable_income' => $taxableIncome,
            'base_tax_unrounded' => $baseTax,
        ]);

        \Log::debug('📉 TAX SERVICE DEBUG', [
            'annual_gross' => $annualGross,
            'regime' => $regime,
            'deductions_80c' => $deductions80C,
            'other_deductions' => $otherDeductions,
            'taxable_income' => $taxableIncome,
            'base_tax_before_special' => $baseTax,
            'special_incomes' => $specialIncomes,
            'special_tax' => $this->calculateSpecialRateTax($specialIncomes, $companyId, $financialYear),
            'standard_deduction' => ($regime === 'new' ? config('tax.new_regime.standard_deduction') : config('tax.old_regime.standard_deduction')),
        ]);

        $specialTax = $this->calculateSpecialRateTax($specialIncomes, $companyId, $financialYear);

        // dd("Base + special tax", $baseTax, $specialTax);
        $totalBaseTax = $baseTax + $specialTax;

        \Log::debug('🎯 TAX CALCULATION STEP 3: SPECIAL TAX', [
            'special_incomes' => $specialIncomes,
            'special_tax_unrounded' => $specialTax,
            'total_base_plus_special_tax' => $totalBaseTax,
        ]);

        $totalTaxableIncomeForRebate = $taxableIncome + array_sum($specialIncomes);
        $rebate = $this->calculate87ARebate($totalTaxableIncomeForRebate, $baseTax, $regime); // Rebate only on base slab tax usually, but sometimes total depending on laws
        $taxAfterRebate = max(0, $totalBaseTax - $rebate);
        
        \Log::debug('🎯 TAX CALCULATION STEP 4: REBATE 87A', [
            'rebate_87a_unrounded' => $rebate,
            'tax_after_rebate' => $taxAfterRebate,
        ]);

        // Include special incomes in total income for surcharge threshold calculation
        $totalIncomeForSurcharge = $taxableIncome + array_sum($specialIncomes);
        $totalSpecialIncomes = array_sum($specialIncomes);

        $surchargeData = $this->calculateSurchargeAndMarginalRelief($totalIncomeForSurcharge, $baseTax, $specialTax, $totalSpecialIncomes, $regime, $companyId, $financialYear, $dividendIncome, $taxableIncome);
        $surcharge = $surchargeData['surcharge'];
        $marginalRelief = $surchargeData['marginal_relief'];

        $taxAfterSurcharge = max(0, $taxAfterRebate + $surcharge - $marginalRelief);

        $cessRate = $this->taxConfig->getCessRate($companyId, $financialYear) / 100;
        $cessBeforeRounding = $taxAfterSurcharge * $cessRate;
        $cess = round($cessBeforeRounding, 2);

        $totalAnnualTaxBeforeRounding = $taxAfterSurcharge + $cessBeforeRounding;
        $totalAnnualTax = round($totalAnnualTaxBeforeRounding, 2);
        
        \Log::debug('💰 CESS AND FINAL TAX CALCULATION DETAILED', [
            'tax_after_rebate_unrounded' => $taxAfterRebate,
            'surcharge_rounded' => $surcharge,
            'marginal_relief_rounded' => $marginalRelief,
            'tax_after_surcharge_unrounded' => $taxAfterSurcharge,
            'cess_rate_pct' => ($cessRate * 100),
            'cess_rate_decimal' => $cessRate,
            'cess_before_rounding' => $cessBeforeRounding,
            'cess_after_rounding' => $cess,
            'total_annual_tax_before_final_rounding' => $totalAnnualTaxBeforeRounding,
            'total_annual_tax_after_final_rounding' => $totalAnnualTax,
        ]);
        
        $remainingTax = max(0, $totalAnnualTax - $ytdTaxDeducted);
        $monthlyTds = round($remainingTax / $remainingMonths, 2);

        $totalSpecialIncomes = array_sum($specialIncomes);
        $totalGrossIncome = $annualGross + $totalSpecialIncomes;
        $totalTaxableIncome = $taxableIncome + $totalSpecialIncomes;

        \Log::debug('✅ TAX CALCULATION COMPLETE SUMMARY', [
            'gross_income' => $totalGrossIncome,
            'total_deductions' => ($regime === 'old') ? ($annualGross - $taxableIncome) : 0,
            'taxable_income' => $totalTaxableIncome,
            'slab_gross_income' => $annualGross,
            'slab_taxable_income' => $taxableIncome,
            '---COMPONENTS---' => [
                'base_tax_unrounded' => $baseTax,
                'special_tax_unrounded' => $specialTax,
                'total_base_special' => $baseTax + $specialTax,
                'rebate_87a' => $rebate,
                'tax_after_rebate' => $taxAfterRebate,
                'surcharge_rounded' => $surcharge,
                'marginal_relief_rounded' => $marginalRelief,
                'tax_after_surcharge' => $taxAfterSurcharge,
                'cess_unrounded' => $cessBeforeRounding,
                'cess_rounded' => $cess,
            ],
            'total_annual_tax_final_rounded' => $totalAnnualTax,
            'ytd_tax_deducted' => $ytdTaxDeducted,
            'remaining_months' => $remainingMonths,
            'monthly_tds' => $monthlyTds,
        ]);

        $breakdown = [
            'gross_income' => $totalGrossIncome,
            'total_deductions' => ($regime === 'old') ? ($annualGross - $taxableIncome) : 0,
            'taxable_income' => $totalTaxableIncome,
            'slab_gross_income' => $annualGross,
            'slab_taxable_income' => $taxableIncome,
            'special_incomes' => $specialIncomes,
            'special_tax' => $specialTax,
            'base_tax' => $baseTax,
            'rebate_87a' => $rebate,
            'surcharge' => $surcharge,
            'surcharge_normal' => $surchargeData['surcharge_normal'] ?? 0,
            'surcharge_special' => $surchargeData['surcharge_special'] ?? 0,
            'marginal_relief' => $marginalRelief,
            'cess' => $cess,
            'total_annual_tax' => $totalAnnualTax,
            'ytd_tax_deducted' => $ytdTaxDeducted,
            'remaining_months' => $remainingMonths,
            'monthly_tds' => $monthlyTds
        ];

        // dump('TDS Step-by-Step Debug:', $breakdown);

        return $breakdown;
    }

    protected function calculateTaxableIncome($annualGross, $regime, $deductions80C, $otherDeductions)
    {
        if ($regime === 'new') {
            $stdDeduction = config('tax.new_regime.standard_deduction', 75000);
            return max(0, $annualGross - $stdDeduction);
        } else {
            $stdDeduction = config('tax.old_regime.standard_deduction', 50000);
            $max80c = config('tax.old_regime.max_80c', 150000);
            $totalDeductions = $stdDeduction + min($deductions80C, $max80c) + $otherDeductions;
            return max(0, $annualGross - $totalDeductions);
        }
    }

    protected function calculateSlabTax($taxableIncome, $regime, $companyId, $financialYear)
    {
        $slabs = $this->taxConfig->getSlabs($companyId, $regime, $financialYear);

        $tax = 0;

        foreach ($slabs as $slab) {
            if ($taxableIncome > $slab->min_amount) {
                $taxableAmountInSlab = $slab->max_amount ? min($taxableIncome, $slab->max_amount) - $slab->min_amount : $taxableIncome - $slab->min_amount;
                $tax += $taxableAmountInSlab * ($slab->tax_rate / 100);
            }
        }

        return round($tax, 2);
    }

    protected function calculateSpecialRateTax($specialIncomes, $companyId, $financialYear)
    {
        $specialTax = 0;
        foreach ($specialIncomes as $type => $amount) {
            $rate = $this->taxConfig->getSpecialRate($companyId, $financialYear, $type);
            $threshold = $this->taxConfig->getSpecialRateExemption($companyId, $financialYear, $type);
            $taxableAmount = max(0, $amount - $threshold);
            $specialTax += $taxableAmount * ($rate / 100);
        }
        return round($specialTax, 2);
    }

    protected function calculate87ARebate($taxableIncome, $baseTax, $regime)
    {
        $limit = config("tax.{$regime}_regime.rebate_87a_limit", 0);
        $maxRebate = config("tax.{$regime}_regime.rebate_87a_max", 0);

        if ($regime === 'new') {
            if ($taxableIncome <= $limit)
                return min($baseTax, $maxRebate);

            // Marginal Relief for 87A (New Regime)
            $incomeAboveLimit = $taxableIncome - $limit;
            $taxPayable = $incomeAboveLimit;
            if ($baseTax > $taxPayable && $incomeAboveLimit <= $maxRebate) {
                return $baseTax - $taxPayable;
            }
        } else {
            if ($taxableIncome <= $limit)
                return min($baseTax, $maxRebate);
        }
        return 0;
    }

    protected function calculateSurchargeAndMarginalRelief($totalIncomeForSurcharge, $baseTax, $specialTax, $totalSpecialIncomes, $regime, $companyId, $financialYear, $dividendIncome = 0, $taxableIncome = 0)
    {
        $surchargeSlabs = $this->taxConfig->getSurcharges($companyId, $regime, $financialYear);

        $rate = 0;
        $threshold = 0;

        // Find applicable surcharge
        $applicableSlab = null;
        foreach ($surchargeSlabs as $slab) {
            if ($totalIncomeForSurcharge > $slab->min_amount) {
                $applicableSlab = $slab;
            }
        }

        if ($applicableSlab) {
            $rate = $applicableSlab->surcharge_rate / 100;
            $threshold = $applicableSlab->min_amount;
        }

        $surcharge = 0;
        $marginalRelief = 0;

        if ($rate > 0) {
            $specialRate = min(0.15, $rate); // Surcharge on Special Incomes and Dividend is capped at 15%
            
            // DETAILED SURCHARGE CALCULATION (non-rounded)
            $dividendTax = 0;
            if ($dividendIncome > 0 && $taxableIncome > 0) {
                // Calculate proportional tax for dividend income
                $dividendTax = ($baseTax / $taxableIncome) * $dividendIncome;
            }
            
            $baseTaxExcludingDividend = max(0, $baseTax - $dividendTax);
            
            $baseTaxSurcharge = $baseTaxExcludingDividend * $rate; // Surcharge on base tax (excluding dividend)
            $dividendTaxSurcharge = $dividendTax * $specialRate; // Surcharge on dividend tax (capped at 15%)
            $specialTaxSurcharge = $specialTax * $specialRate; // Surcharge on special tax (capped at 15%)
            
            $surchargeBeforeRounding = $baseTaxSurcharge + $dividendTaxSurcharge + $specialTaxSurcharge;
            $surcharge = $surchargeBeforeRounding; // Will be rounded later
            
            \Log::debug('🧾 SURCHARGE CALCULATION DETAILED', [
                'total_income_for_surcharge' => $totalIncomeForSurcharge,
                'applicable_slab_min' => $applicableSlab->min_amount ?? null,
                'applicable_slab_rate_pct' => ($applicableSlab->surcharge_rate ?? 0),
                'surcharge_rate_decimal' => $rate,
                'base_tax_unrounded' => $baseTax,
                'base_tax_surcharge_unrounded' => $baseTaxSurcharge,
                'special_tax_unrounded' => $specialTax,
                'special_rate_decimal' => $specialRate,
                'special_tax_surcharge_unrounded' => $specialTaxSurcharge,
                'surcharge_before_rounding' => $surchargeBeforeRounding,
            ]);

            // Calculate Marginal Relief
            // Determine the composition of income at the threshold
            // We assume Special Incomes remain the same, and Normal Income is reduced
            $normalIncomeAtThreshold = max(0, $threshold - $totalSpecialIncomes);
            $baseTaxOnThreshold = $this->calculateSlabTax($normalIncomeAtThreshold, $regime, $companyId, $financialYear);
            $specialTaxOnThreshold = $specialTax;

            $thresholdRate = 0;
            foreach ($surchargeSlabs as $slab) {
                if ($threshold > $slab->min_amount && $slab->min_amount < $applicableSlab->min_amount) {
                    $thresholdRate = $slab->surcharge_rate / 100;
                }
            }
            $specialThresholdRate = min(0.15, $thresholdRate);
            
            $dividendTaxAtThreshold = 0;
            if ($dividendIncome > 0 && $normalIncomeAtThreshold > 0) {
                $dividendTaxAtThreshold = ($baseTaxOnThreshold / $normalIncomeAtThreshold) * $dividendIncome;
            }
            $baseTaxExcludingDividendAtThreshold = max(0, $baseTaxOnThreshold - $dividendTaxAtThreshold);
            
            $surchargeOnThreshold = ($baseTaxExcludingDividendAtThreshold * $thresholdRate) + ($dividendTaxAtThreshold * $specialThresholdRate) + ($specialTaxOnThreshold * $specialThresholdRate);

            $totalTaxOnThreshold = $baseTaxOnThreshold + $specialTaxOnThreshold + $surchargeOnThreshold;
            $totalTaxCalculated = $baseTax + $specialTax + $surchargeBeforeRounding;
            $extraIncome = $totalIncomeForSurcharge - $threshold;

            if ($totalTaxCalculated > ($totalTaxOnThreshold + $extraIncome)) {
                $marginalRelief = $totalTaxCalculated - ($totalTaxOnThreshold + $extraIncome);
            }

            \Log::debug('🧾 SURCHARGE & MARGINAL RELIEF DEBUG', [
                'base_tax_on_threshold' => $baseTaxOnThreshold,
                'special_tax_on_threshold' => $specialTaxOnThreshold,
                'threshold_surcharge_rate' => $thresholdRate,
                'surcharge_on_threshold_unrounded' => $surchargeOnThreshold,
                'total_tax_on_threshold_unrounded' => $totalTaxOnThreshold,
                'total_tax_calculated_unrounded' => $totalTaxCalculated,
                'extra_income' => $extraIncome,
                'marginal_relief_before_rounding' => $marginalRelief,
            ]);
        }

        return [
            'surcharge' => round($surcharge, 2),
            'surcharge_normal' => isset($specialRate) ? round($baseTax * $rate, 2) : 0,
            'surcharge_special' => isset($specialRate) ? round($specialTax * $specialRate, 2) : 0,
            'marginal_relief' => round($marginalRelief, 2)
        ];
    }
}
