<?php

namespace App\Services;

class TaxCalculationService
{
    /**
     * Calculate tax based on the provided slab rates.
     * 
     * Slab Rates:
     * Upto 4,00,000 -> 0%
     * 4,00,001 to 8,00,000 -> 5%
     * 8,00,001 to 12,00,000 -> 10%
     * 12,00,001 to 16,00,000 -> 15%
     * 16,00,001 to 20,00,000 -> 20%
     * 20,00,001 to 24,00,000 -> 25%
     * Above 24,00,000 -> 30%
     * 
     * @param float $income
     * @return float
     */
    public function calculateTax(float $income): float
    {
        $tax = 0.0;

        if ($income <= 400000) {
            return $tax;
        }

        // Slab 1: 4,00,001 to 8,00,000 (5%)
        if ($income > 400000) {
            $taxableInThisSlab = min($income, 800000) - 400000;
            $tax += $taxableInThisSlab * 0.05;
        }

        // Slab 2: 8,00,001 to 12,00,000 (10%)
        if ($income > 800000) {
            $taxableInThisSlab = min($income, 1200000) - 800000;
            $tax += $taxableInThisSlab * 0.10;
        }

        // Slab 3: 12,00,001 to 16,00,000 (15%)
        if ($income > 1200000) {
            $taxableInThisSlab = min($income, 1600000) - 1200000;
            $tax += $taxableInThisSlab * 0.15;
        }

        // Slab 4: 16,00,001 to 20,00,000 (20%)
        if ($income > 1600000) {
            $taxableInThisSlab = min($income, 2000000) - 1600000;
            $tax += $taxableInThisSlab * 0.20;
        }

        // Slab 5: 20,00,001 to 24,00,000 (25%)
        if ($income > 2000000) {
            $taxableInThisSlab = min($income, 2400000) - 2000000;
            $tax += $taxableInThisSlab * 0.25;
        }

        // Slab 6: Above 24,00,000 (30%)
        if ($income > 2400000) {
            $taxableInThisSlab = $income - 2400000;
            $tax += $taxableInThisSlab * 0.30;
        }

        return $tax;
    }
}
