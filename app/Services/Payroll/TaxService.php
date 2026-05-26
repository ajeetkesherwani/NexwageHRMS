<?php

namespace App\Services\Payroll;

class TaxService
{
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

    protected function calculateNewRegimeTax($annualGross)
    {
        $taxableIncome = max(0, $annualGross - 75000);

        if ($taxableIncome <= 700000) {
            return 0;
        }

        $tax = 0;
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

        return round($tax + ($tax * 0.04), 2);
    }

    protected function calculateOldRegimeTax($annualGross, $deductions80C, $otherDeductions)
    {
        $totalDeductions = 50000 + min($deductions80C, 150000) + $otherDeductions;
        $taxableIncome = max(0, $annualGross - $totalDeductions);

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

        return round($tax + ($tax * 0.04), 2);
    }
}
