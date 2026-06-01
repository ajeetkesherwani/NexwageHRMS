<?php

namespace App\Services\Payroll;

use App\Models\CompanyPerquisiteDefinition;
use App\Models\SalaryComponent;

class ComponentAmountResolver
{
    public static function isPercentageType(SalaryComponent|CompanyPerquisiteDefinition $item): bool
    {
        return ($item->calculation_type ?? '') === 'percentage'
            || ($item->valuation_method ?? '') === 'percentage';
    }

    public static function percentageValue(SalaryComponent|CompanyPerquisiteDefinition $item): float
    {
        if (($item->calculation_type ?? '') === 'percentage') {
            return (float) ($item->default_value ?? 0);
        }

        return (float) ($item->percentage_value ?? 0);
    }

    /**
     * Monthly rupee amount. For percentage types, pass employee basic salary.
     */
    public static function resolveMonthlyAmount(
        SalaryComponent|CompanyPerquisiteDefinition $item,
        ?float $basicSalary = null
    ): float {
        if (self::isPercentageType($item)) {
            $pct = self::percentageValue($item);
            if ($pct <= 0) {
                return 0.0;
            }
            if ($basicSalary !== null && $basicSalary > 0) {
                return round($basicSalary * ($pct / 100), 2);
            }

            return 0.0;
        }

        return self::resolveDefaultMonthly($item);
    }

    public static function resolveDefaultMonthly(SalaryComponent|CompanyPerquisiteDefinition $item): float
    {
        if ($item->calculation_type === 'per_unit' || $item->valuation_method === 'per_unit') {
            $rate = (float) ($item->unit_rate ?? 0);
            $units = (float) ($item->units_per_period ?? 0);

            if ($rate > 0 && $units > 0) {
                return round($rate * $units, 2);
            }
        }

        if (self::isPercentageType($item)) {
            return 0.0;
        }

        return (float) ($item->default_value ?? $item->fixed_amount ?? 0);
    }

    public static function formatDefaultColumn(
        SalaryComponent|CompanyPerquisiteDefinition $item,
        ?float $basicSalary = null
    ): string {
        if (self::isPercentageType($item)) {
            $pct = self::percentageValue($item);
            $label = rtrim(rtrim(number_format($pct, 2), '0'), '.').'% '.__('of Basic');
            if ($basicSalary !== null && $basicSalary > 0) {
                $amount = self::resolveMonthlyAmount($item, $basicSalary);

                return $label.' · ₹'.number_format($amount, 2);
            }

            return $label;
        }

        return '₹'.number_format(self::resolveDefaultMonthly($item), 2);
    }

    public static function paymentFrequencyLabel(string $frequency): string
    {
        return match ($frequency) {
            'monthly' => __('Monthly'),
            'quarterly' => __('Quarterly'),
            'half_yearly' => __('Half yearly'),
            'annual' => __('Annual'),
            'one_time' => __('One time'),
            default => ucfirst(str_replace('_', ' ', $frequency)),
        };
    }

    public static function unitTypeLabel(string $unitType): string
    {
        return match ($unitType) {
            'per_meal' => __('Per meal'),
            'per_day' => __('Per day'),
            'per_km' => __('Per KM'),
            'per_unit' => __('Per unit'),
            default => __('Fixed amount'),
        };
    }
}
