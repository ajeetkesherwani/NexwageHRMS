<?php

namespace App\Services\Payroll;

use App\Models\Employee;
use App\Models\EmployeeSalaryStructure;
use App\Models\EmployeePerquisiteAssignment;

class TaxableSalaryService
{
    public function __construct(
        protected GrossEarningService $grossEarningService
    ) {}

    public function calculateTaxableSalary(int $employeeId, ?string $monthYear = null, ?string $taxRegime = null): float
    {
        return $this->resolve($employeeId, $monthYear, $taxRegime)['total'];
    }

    public function resolve(int $employeeId, ?string $monthYear = null, ?string $taxRegime = null): array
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

        $total = $gross['total'] + $taxableAllowances + $taxablePerquisites;

        return [
            'month_year' => $monthYear,
            'tax_regime' => $taxRegime,
            'gross_earning' => $gross['total'],
            'taxable_allowances' => round($taxableAllowances, 2),
            'taxable_perquisites' => round($taxablePerquisites, 2),
            'total' => (float) max(0, round($total, 2)),
            'gross_breakdown' => $gross,
        ];
    }
}
  