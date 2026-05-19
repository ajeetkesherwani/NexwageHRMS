<?php

namespace App\Services\Payroll;

use App\Models\CompanyPerquisiteDefinition;
use App\Models\SalaryComponent;

class ComponentAmountResolver
{
    public static function resolveDefaultMonthly(SalaryComponent|CompanyPerquisiteDefinition $item): float
    {
        if ($item->calculation_type === 'per_unit' || $item->valuation_method === 'per_unit') {
            $rate = (float) ($item->unit_rate ?? 0);
            $units = (float) ($item->units_per_period ?? 0);

            if ($rate > 0 && $units > 0) {
                return round($rate * $units, 2);
            }
        }

        if (($item->calculation_type ?? '') === 'percentage' || ($item->valuation_method ?? '') === 'percentage') {
            return (float) ($item->default_value ?? $item->percentage_value ?? 0);
        }

        return (float) ($item->default_value ?? $item->fixed_amount ?? 0);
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
