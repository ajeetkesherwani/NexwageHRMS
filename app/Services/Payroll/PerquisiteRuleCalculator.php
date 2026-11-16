<?php

namespace App\Services\Payroll;

use App\Models\CompanyPerquisiteDefinition;

/**
 * Monthly perquisite value "as per IT rule chart" for Rent Free Accommodation and Vehicle.
 *
 * Settings come from the perquisite master (defaults) and can be overridden per employee
 * at allocation time. "Salary" in the chart = employee monthly basic salary.
 */
class PerquisiteRuleCalculator
{
    public const METHOD = 'rule_based';

    public const CATEGORIES = ['accommodation', 'vehicle'];

    // Accommodation owned by employer: % of salary by city population (2011 Census).
    public const POPULATION_RATES = [
        'above_40_lakh' => 10.0,
        '15_to_40_lakh' => 7.5,
        'upto_15_lakh' => 5.0,
    ];

    // Car used for both official + personal purpose (per month).
    public const CAR_RATES = [
        'employer' => ['upto_1600' => 1800.0, 'above_1600' => 2400.0], // expense reimbursed / met by employer
        'employee' => ['upto_1600' => 600.0, 'above_1600' => 900.0],   // expense directly met by employee
    ];

    public const DRIVER_AMOUNT = 900.0;

    public const OTHER_CONVEYANCE_DEDUCTION = 900.0;

    public static function isRuleBased($definition): bool
    {
        return ($definition->valuation_method ?? null) === self::METHOD
            && in_array($definition->category ?? null, self::CATEGORIES, true);
    }

    /** Master-level settings (stored on company_perquisite_definitions.meta). */
    public static function masterKeys(string $category): array
    {
        return match ($category) {
            'accommodation' => ['accommodation_type', 'city_population'],
            'vehicle' => ['engine_capacity', 'owned_by', 'driver_provided', 'usage', 'expense_borne_by'],
            default => [],
        };
    }

    /** Employee-level inputs (stored on employee_perquisite_assignments.meta). */
    public static function employeeKeys(string $category): array
    {
        return match ($category) {
            'accommodation' => array_merge(self::masterKeys($category), [
                'rent_recovered', 'actual_rent', 'license_fee', 'furniture_cost', 'furniture_rent',
            ]),
            'vehicle' => array_merge(self::masterKeys($category), ['actual_expense']),
            default => [],
        };
    }

    public static function defaults(string $category): array
    {
        return match ($category) {
            'accommodation' => [
                'accommodation_type' => 'employer_owned',
                'city_population' => 'above_40_lakh',
                'rent_recovered' => 0,
                'actual_rent' => 0,
                'license_fee' => 0,
                'furniture_cost' => 0,
                'furniture_rent' => 0,
            ],
            'vehicle' => [
                'engine_capacity' => 'upto_1600',
                'owned_by' => 'employer',
                'driver_provided' => '0',
                'usage' => 'both',
                'expense_borne_by' => 'employer',
                'actual_expense' => 0,
            ],
            default => [],
        };
    }

    /** Keep only known keys with allowed values; unknown/invalid values fall back to defaults. */
    public static function sanitize(string $category, ?array $input, array $keys): array
    {
        $input = $input ?? [];
        $defaults = self::defaults($category);
        $allowed = [
            'accommodation_type' => ['central_govt', 'employer_owned', 'leased', 'hotel'],
            'city_population' => array_keys(self::POPULATION_RATES),
            'engine_capacity' => ['upto_1600', 'above_1600'],
            'owned_by' => ['employer', 'employee'],
            'driver_provided' => ['0', '1'],
            'usage' => ['official', 'personal', 'both', 'other_conveyance'],
            'expense_borne_by' => ['employer', 'employee'],
        ];

        $clean = [];
        foreach ($keys as $key) {
            $value = $input[$key] ?? $defaults[$key] ?? null;
            if (isset($allowed[$key])) {
                $value = (string) $value;
                $clean[$key] = in_array($value, $allowed[$key], true) ? $value : (string) $defaults[$key];
            } else {
                $clean[$key] = max(0, round((float) $value, 2));
            }
        }

        return $clean;
    }

    /** Master defaults + employee overrides. */
    public static function resolveInputs(CompanyPerquisiteDefinition $definition, ?array $employeeMeta = null): array
    {
        $category = (string) $definition->category;
        $merged = array_merge(
            self::defaults($category),
            is_array($definition->meta) ? $definition->meta : [],
            is_array($employeeMeta) ? $employeeMeta : []
        );

        return self::sanitize($category, $merged, self::employeeKeys($category));
    }

    /**
     * @return array{amount: float, formula: string}
     */
    public static function calculate(string $category, array $inputs, float $monthlySalary): array
    {
        $inputs = self::sanitize($category, $inputs, self::employeeKeys($category));

        return match ($category) {
            'accommodation' => self::accommodation($inputs, $monthlySalary),
            'vehicle' => self::vehicle($inputs),
            default => ['amount' => 0.0, 'formula' => ''],
        };
    }

    protected static function accommodation(array $in, float $salary): array
    {
        $recovered = (float) $in['rent_recovered'];
        $furniture = round(((float) $in['furniture_cost'] * 0.10) / 12, 2) + (float) $in['furniture_rent'];
        $money = fn ($v) => '₹'.number_format((float) $v, 2);

        switch ($in['accommodation_type']) {
            case 'central_govt':
                $base = (float) $in['license_fee'];
                $formula = __('License fee :fee', ['fee' => $money($base)]);
                $furniture = 0.0;
                break;

            case 'leased':
                $tenPct = round($salary * 0.10, 2);
                $base = min((float) $in['actual_rent'], $tenPct);
                $formula = __('Lower of actual rent :rent or 10% of salary :pct', [
                    'rent' => $money($in['actual_rent']), 'pct' => $money($tenPct),
                ]);
                break;

            case 'hotel':
                $pct24 = round($salary * 0.24, 2);
                $base = min((float) $in['actual_rent'], $pct24);
                $formula = __('Lower of actual rent :rent or 24% of salary :pct', [
                    'rent' => $money($in['actual_rent']), 'pct' => $money($pct24),
                ]);
                $furniture = 0.0;
                break;

            case 'employer_owned':
            default:
                $rate = self::POPULATION_RATES[$in['city_population']] ?? 10.0;
                $base = round($salary * $rate / 100, 2);
                $formula = __(':rate% of salary :salary', [
                    'rate' => rtrim(rtrim(number_format($rate, 2), '0'), '.'),
                    'salary' => $money($salary),
                ]);
                break;
        }

        if ($furniture > 0) {
            $formula .= ' + '.__('furniture :amt', ['amt' => $money($furniture)]);
        }
        if ($recovered > 0) {
            $formula .= ' − '.__('rent recovered :amt', ['amt' => $money($recovered)]);
        }

        return [
            'amount' => max(0, round($base + $furniture - $recovered, 2)),
            'formula' => $formula,
        ];
    }

    protected static function vehicle(array $in): array
    {
        $money = fn ($v) => '₹'.number_format((float) $v, 2);

        switch ($in['usage']) {
            case 'official':
                return ['amount' => 0.0, 'formula' => __('Used exclusively for official duties — Nil')];

            case 'personal':
                return [
                    'amount' => round((float) $in['actual_expense'], 2),
                    'formula' => __('Used exclusively for personal purpose — actual expense :amt', ['amt' => $money($in['actual_expense'])]),
                ];

            case 'other_conveyance':
                $amount = max(0, round((float) $in['actual_expense'] - self::OTHER_CONVEYANCE_DEDUCTION, 2));

                return [
                    'amount' => $amount,
                    'formula' => __('Actual expense :amt − ₹900', ['amt' => $money($in['actual_expense'])]),
                ];

            case 'both':
            default:
                // Employee-owned car with reimbursement falls in the same chart row as "reimbursed by employer".
                $payer = $in['owned_by'] === 'employee' ? 'employer' : $in['expense_borne_by'];
                $base = self::CAR_RATES[$payer][$in['engine_capacity']];
                $driver = $in['driver_provided'] === '1' ? self::DRIVER_AMOUNT : 0.0;
                $formula = __(':cc, expense :who — :amt', [
                    'cc' => $in['engine_capacity'] === 'above_1600' ? __('Engine above 1.6 L') : __('Engine up to 1.6 L'),
                    'who' => $payer === 'employer' ? __('reimbursed by employer') : __('met by employee'),
                    'amt' => $money($base),
                ]);
                if ($driver > 0) {
                    $formula .= ' + '.__('driver ₹900');
                }

                return ['amount' => round($base + $driver, 2), 'formula' => $formula];
        }
    }
}
