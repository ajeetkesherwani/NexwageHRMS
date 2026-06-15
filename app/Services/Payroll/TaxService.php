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
        $financialYear = '2024-2025'
    ) {
        if ($remainingMonths <= 0) {
            $remainingMonths = 1; // Prevent division by zero
        }

        // dump($annualGross, $regime, $deductions80C, $otherDeductions);
        $taxableIncome = $this->calculateTaxableIncome($annualGross, $regime, $deductions80C, $otherDeductions);
        $baseTax = $this->calculateSlabTax($taxableIncome, $regime, $companyId, $financialYear);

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

        $rebate = $this->calculate87ARebate($taxableIncome, $baseTax, $regime); // Rebate only on base slab tax usually, but sometimes total depending on laws
        $taxAfterRebate = max(0, $totalBaseTax - $rebate);

        // Include special incomes in total income for surcharge threshold calculation
        $totalIncomeForSurcharge = $taxableIncome + array_sum($specialIncomes);
        $totalSpecialIncomes = array_sum($specialIncomes);

        $surchargeData = $this->calculateSurchargeAndMarginalRelief($totalIncomeForSurcharge, $baseTax, $specialTax, $totalSpecialIncomes, $regime, $companyId, $financialYear);
        $surcharge = $surchargeData['surcharge'];
        $marginalRelief = $surchargeData['marginal_relief'];

        $taxAfterSurcharge = max(0, $taxAfterRebate + $surcharge - $marginalRelief);

        $cessRate = $this->taxConfig->getCessRate($companyId, $financialYear) / 100;
        $cess = round($taxAfterSurcharge * $cessRate, 2);

        $totalAnnualTax = round($taxAfterSurcharge + $cess, 2);
        $remainingTax = max(0, $totalAnnualTax - $ytdTaxDeducted);
        $monthlyTds = round($remainingTax / $remainingMonths, 2);

        $totalSpecialIncomes = array_sum($specialIncomes);
        $totalGrossIncome = $annualGross + $totalSpecialIncomes;
        $totalTaxableIncome = $taxableIncome + $totalSpecialIncomes;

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

    protected function calculateSurchargeAndMarginalRelief($totalIncomeForSurcharge, $baseTax, $specialTax, $totalSpecialIncomes, $regime, $companyId, $financialYear)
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
            $specialRate = min(0.15, $rate); // Surcharge on Special Incomes is capped at 15%
            $surcharge = ($baseTax * $rate) + ($specialTax * $specialRate);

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
            $surchargeOnThreshold = ($baseTaxOnThreshold * $thresholdRate) + ($specialTaxOnThreshold * $specialThresholdRate);

            $totalTaxOnThreshold = $baseTaxOnThreshold + $specialTaxOnThreshold + $surchargeOnThreshold;
            $totalTaxCalculated = $baseTax + $specialTax + $surcharge;
            $extraIncome = $totalIncomeForSurcharge - $threshold;

            if ($totalTaxCalculated > ($totalTaxOnThreshold + $extraIncome)) {
                $marginalRelief = $totalTaxCalculated - ($totalTaxOnThreshold + $extraIncome);
            }

            \Log::debug('🧾 SURCHARGE DEBUG', [
                'total_income_for_surcharge' => $totalIncomeForSurcharge,
                'applicable_surcharge_slab' => $applicableSlab ? [
                    'min' => $applicableSlab->min_amount,
                    'max' => $applicableSlab->max_amount,
                    'rate' => $applicableSlab->surcharge_rate,
                ] : null,
                'threshold' => $threshold,
                'base_tax' => $baseTax,
                'surcharge_rate' => $rate,
                'surcharge' => $surcharge,
                'base_tax_on_threshold' => $baseTaxOnThreshold,
                'threshold_rate' => $thresholdRate,
                'surcharge_on_threshold' => $surchargeOnThreshold,
                'total_tax_on_threshold' => $totalTaxOnThreshold,
                'total_tax_calculated' => $totalTaxCalculated,
                'extra_income' => $extraIncome,
                'marginal_relief' => $marginalRelief,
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
