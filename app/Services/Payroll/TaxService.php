<?php

namespace App\Services\Payroll;

class TaxService
{
    /**
     * Calculate Income Tax (TDS) based on Regime and Projected Annual Gross
     * Accurate monthly projection logic: (Annual Tax - Tax Paid) / Remaining Months
     */
    public function calculateTDS($annualGross, $ytdTaxDeducted = 0, $remainingMonths = 12, $regime = 'new', $deductions80C = 0, $otherDeductions = 0)
    {
        if ($remainingMonths <= 0) {
            return 0;
        }

        $totalEstimatedTax = ($regime === 'new') 
            ? $this->calculateNewRegimeTax($annualGross)
            : $this->calculateOldRegimeTax($annualGross, $deductions80C, $otherDeductions);

        $remainingTax = max(0, $totalEstimatedTax - $ytdTaxDeducted);
        
        return round($remainingTax / $remainingMonths, 2);
    }

    /**
     * New Tax Regime (FY 2024-25 / AY 2025-26 logic)
     */
    protected function calculateNewRegimeTax($annualGross)
    {
        $taxableIncome = max(0, $annualGross - 75000); // Standard Deduction 75k in new regime
        
        // Rebate under 87A: Up to 7 Lakhs no tax
        if ($taxableIncome <= 700000) {
            return 0;
        }

        $tax = 0;
        // Slabs implementation
        if ($taxableIncome > 300000) {
            $tax += (min($taxableIncome, 600000) - 300000) * 0.05;
        }
        if ($taxableIncome > 600000) {
            $tax += (min($taxableIncome, 900000) - 600000) * 0.10;
        }
        if ($taxableIncome > 900000) {
            $tax += (min($taxableIncome, 1200000) - 900000) * 0.15;
        }
        if ($taxableIncome > 1200000) {
            $tax += (min($taxableIncome, 1500000) - 1200000) * 0.20;
        }
        if ($taxableIncome > 1500000) {
            $tax += ($taxableIncome - 1500000) * 0.30;
        }

        return round($tax + ($tax * 0.04), 2); // 4% Cess
    }

    /**
     * Old Tax Regime logic
     */
    protected function calculateOldRegimeTax($annualGross, $deductions80C, $otherDeductions)
    {
        $standardDeduction = 50000;
        $max80C = 150000;
        
        $totalDeductions = $standardDeduction + min($deductions80C, $max80C) + $otherDeductions;
        $taxableIncome = max(0, $annualGross - $totalDeductions);

        // Rebate 87A: Up to 5 Lakhs no tax
        if ($taxableIncome <= 500000) {
            return 0;
        }

        $tax = 0;
        if ($taxableIncome > 250000) {
            $tax += (min($taxableIncome, 500000) - 250000) * 0.05;
        }
        if ($taxableIncome > 500000) {
            $tax += (min($taxableIncome, 1000000) - 500000) * 0.20;
        }
        if ($taxableIncome > 1000000) {
            $tax += ($taxableIncome - 1000000) * 0.30;
        }

        return round($tax + ($tax * 0.04), 2); // 4% Cess
    }
}
