<?php

namespace App\Services\Payroll;

use App\Models\Employee;
use App\Models\EmployeeSalaryStructure;
use App\Models\EmployeePerquisiteAssignment;

class TaxableSalaryService
{
    public function __construct(
        protected GrossEarningService $grossEarningService
    ) {
    }

    public function calculateTaxableSalary(int $employeeId, ?string $monthYear = null, ?string $taxRegime = null, float $dynamicLop = 0.0): float
    {
        return $this->resolve($employeeId, $monthYear, $taxRegime, $dynamicLop)['total'];
    }

    public function resolve(int $employeeId, ?string $monthYear = null, ?string $taxRegime = null, float $dynamicLop = 0.0): array
    {
        $monthYear = $monthYear ?: PayrollMonthYearHelper::formatFromDate(now());
        $taxRegime = $taxRegime ?? Employee::whereKey($employeeId)->value('tax_regime') ?? 'new';

        $gross = $this->grossEarningService->resolve($employeeId, $monthYear);

        $taxableAllowances = (float) EmployeeSalaryStructure::where('employee_id', $employeeId)
            ->where('is_active', true)
            ->whereHas('salaryComponent', function ($query) {
                $query->where('is_taxable', true)
                    ->where('category', 'allowance');
            })
            ->sum('amount');

        $perquisiteTaxColumn = $taxRegime === 'old' ? 'taxable_old_regime' : 'taxable_new_regime';

        $taxablePerquisites = (float) EmployeePerquisiteAssignment::where('employee_id', $employeeId)
            ->where('is_active', true)
            ->whereHas('definition', function ($query) use ($perquisiteTaxColumn) {
                $query->where($perquisiteTaxColumn, true);
            })
            ->sum('assigned_amount');

        $baseGrossWithoutAllowancesOrPerquisites = max(
            0,
            $gross['total']
                - ($gross['non_taxable_allowances'] ?? 0)
                - ($gross['taxable_allowances'] ?? 0)
                - ($gross['non_taxable_perquisites'] ?? 0)
                - ($gross['taxable_perquisites'] ?? 0)
                - $dynamicLop
        );
        $total = $baseGrossWithoutAllowancesOrPerquisites + $taxableAllowances + $taxablePerquisites;

        // Debug logging for taxable income calculation
        \Log::debug('🔍 TAXABLE SALARY CALCULATION DEBUG', [
            'employee_id' => $employeeId,
            'month_year' => $monthYear,
            'tax_regime' => $taxRegime,
            '---STEP_1_GROSS_EARNINGS---' => $gross['total'],
            'dynamic_lop_deducted' => $dynamicLop,
            'gross_breakdown' => $gross,
            '---STEP_2_TAXABLE_ALLOWANCES---' => $taxableAllowances,
            'taxable_allowances_details' => [
                'query_explanation' => 'Sum of salary_component amounts where is_taxable=true AND category=allowance',
                'employee_id_filter' => $employeeId,
                'is_active_filter' => true,
                'amount' => $taxableAllowances,
            ],
            '---STEP_3_TAXABLE_PERQUISITES---' => $taxablePerquisites,
            'taxable_perquisites_details' => [
                'query_explanation' => "Sum of assigned_amount where {$perquisiteTaxColumn}=true",
                'employee_id_filter' => $employeeId,
                'is_active_filter' => true,
                'tax_column_used' => $perquisiteTaxColumn,
                'amount' => $taxablePerquisites,
            ],
            '---STEP_4_CALCULATION---' => [
                'formula' => '(Gross - Dynamic_LOP) + Taxable_Allowances + Taxable_Perquisites',
                'calculation' => "({$gross['total']} - {$dynamicLop}) + {$taxableAllowances} + {$taxablePerquisites} = {$total}",
            ],
            'FINAL_TAXABLE_SALARY' => round($total, 2),
        ]);

        return [
            'month_year' => $monthYear,
            'tax_regime' => $taxRegime,
            'gross_earning' => $gross['total'],
            'dynamic_lop' => $dynamicLop,
            'taxable_allowances' => round($taxableAllowances, 2),
            'taxable_perquisites' => round($taxablePerquisites, 2),
            'total' => (float) max(0, round($total, 2)),
            'gross_breakdown' => $gross,
        ];
    }
}
