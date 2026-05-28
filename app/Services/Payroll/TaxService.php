<?php

namespace App\Services\Payroll;

class TaxService
{
    /**
     * Calculate comprehensive tax and return detailed breakdown.
     */
    public function calculateTDS($annualGross, $ytdTaxDeducted = 0, $remainingMonths = 12, $regime = 'new', $deductions80C = 0, $otherDeductions = 0)
    {
        if ($remainingMonths <= 0) {
            $remainingMonths = 1; // Prevent division by zero
        }

        $taxableIncome = $this->calculateTaxableIncome($annualGross, $regime, $deductions80C, $otherDeductions);
        
        $baseTax = ($regime === 'new')
            ? $this->calculateNewRegimeBaseTax($taxableIncome)
            : $this->calculateOldRegimeBaseTax($taxableIncome);

        $rebate = $this->calculate87ARebate($taxableIncome, $baseTax, $regime);
        $taxAfterRebate = max(0, $baseTax - $rebate);

        $surchargeData = $this->calculateSurchargeAndMarginalRelief($taxableIncome, $taxAfterRebate, $regime);
        $surcharge = $surchargeData['surcharge'];
        $marginalRelief = $surchargeData['marginal_relief'];
        
        $taxAfterSurcharge = max(0, $taxAfterRebate + $surcharge - $marginalRelief);

        $cessRate = config('tax.cess_rate', 0.04);
        $cess = round($taxAfterSurcharge * $cessRate, 2);
        
        $totalAnnualTax = round($taxAfterSurcharge + $cess, 2);
        $remainingTax = max(0, $totalAnnualTax - $ytdTaxDeducted);
        $monthlyTds = round($remainingTax / $remainingMonths, 2);

        return [
            'gross_income' => $annualGross,
            'total_deductions' => ($regime === 'old') ? ($annualGross - $taxableIncome) : 0,
            'taxable_income' => $taxableIncome,
            'base_tax' => $baseTax,
            'rebate_87a' => $rebate,
            'surcharge' => $surcharge,
            'marginal_relief' => $marginalRelief,
            'cess' => $cess,
            'total_annual_tax' => $totalAnnualTax,
            'ytd_tax_deducted' => $ytdTaxDeducted,
            'remaining_months' => $remainingMonths,
            'monthly_tds' => $monthlyTds
        ];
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

    protected function calculateBaseTax($taxableIncome, $slabs)
    {
        $tax = 0;
        foreach ($slabs as $slab) {
            if ($taxableIncome > $slab['min']) {
                $taxableAmountInSlab = $slab['max'] ? min($taxableIncome, $slab['max']) - $slab['min'] : $taxableIncome - $slab['min'];
                $tax += $taxableAmountInSlab * $slab['rate'];
            }
        }
        return round($tax, 2);
    }

    protected function calculateNewRegimeBaseTax($taxableIncome)
    {
        $slabs = config('tax.new_regime.slabs', []);
        return $this->calculateBaseTax($taxableIncome, $slabs);
    }

    protected function calculateOldRegimeBaseTax($taxableIncome)
    {
        $slabs = config('tax.old_regime.slabs', []);
        return $this->calculateBaseTax($taxableIncome, $slabs);
    }

    protected function calculate87ARebate($taxableIncome, $baseTax, $regime)
    {
        $limit = config("tax.{$regime}_regime.rebate_87a_limit", 0);
        $maxRebate = config("tax.{$regime}_regime.rebate_87a_max", 0);

        if ($regime === 'new') {
            if ($taxableIncome <= $limit) return min($baseTax, $maxRebate);
            
            // Marginal Relief for 87A (New Regime)
            // If taxable income slightly exceeds limit: tax shouldn't exceed income above limit.
            $incomeAboveLimit = $taxableIncome - $limit;
            $taxPayable = $incomeAboveLimit;
            if ($baseTax > $taxPayable && $incomeAboveLimit <= $maxRebate) {
                return $baseTax - $taxPayable; 
            }
        } else {
            if ($taxableIncome <= $limit) return min($baseTax, $maxRebate);
        }
        return 0;
    }

    protected function calculateSurchargeAndMarginalRelief($taxableIncome, $baseTax, $regime)
    {
        $surchargeSlabs = config("tax.{$regime}_regime.surcharge_slabs", []);
        
        $rate = 0;
        $threshold = 0;

        // Since slabs are in order, reverse them to find the highest applicable threshold
        $reversedSlabs = array_reverse($surchargeSlabs);
        foreach ($reversedSlabs as $slab) {
            if ($taxableIncome > $slab['min']) {
                $rate = $slab['rate'];
                $threshold = $slab['min'];
                break;
            }
        }

        $surcharge = 0;
        $marginalRelief = 0;

        if ($rate > 0) {
            $surcharge = $baseTax * $rate;
            
            // Calculate Marginal Relief
            $baseTaxOnThreshold = ($regime === 'new') 
                ? $this->calculateNewRegimeBaseTax($threshold) 
                : $this->calculateOldRegimeBaseTax($threshold);
            
            // Calculate surcharge on the threshold amount itself
            $thresholdRate = 0;
            foreach ($reversedSlabs as $slab) {
                if ($threshold > $slab['min']) {
                    $thresholdRate = $slab['rate'];
                    break;
                }
            }
            $surchargeOnThreshold = $baseTaxOnThreshold * $thresholdRate;

            $totalTaxOnThreshold = $baseTaxOnThreshold + $surchargeOnThreshold;
            $totalTaxCalculated = $baseTax + $surcharge;
            $extraIncome = $taxableIncome - $threshold;

            if ($totalTaxCalculated > ($totalTaxOnThreshold + $extraIncome)) {
                $marginalRelief = $totalTaxCalculated - ($totalTaxOnThreshold + $extraIncome);
            }
        }

        return [
            'surcharge' => round($surcharge, 2),
            'marginal_relief' => round($marginalRelief, 2)
        ];
    }
}
