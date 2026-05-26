<?php

namespace App\Services\Payroll;

use App\Models\Employee;
use App\Models\EmployeeSalaryStructure;
use App\Models\EmployeePerquisiteAssignment;
use Carbon\Carbon;

class TaxableSalaryService
{
    public function __construct(
        protected GrossEarningService $grossEarningService
    ) {}

    public function calculateTaxableSalary(int $employeeId, ?string $monthYear = null, ?string $taxRegime = null): float
    {
        $monthYear = $monthYear ?: Carbon::now()->format('Y-m');
        $taxRegime = $taxRegime ?? Employee::whereKey($employeeId)->value('tax_regime') ?? 'new';

        $grossEarning = $this->grossEarningService->calculateGrossEarning($employeeId, $monthYear);

        $taxableAllowances = EmployeeSalaryStructure::where('employee_id', $employeeId)
            ->where('is_active', true)
            ->whereHas('salaryComponent', function ($query) {
                $query->where('is_taxable', true)
                      ->where('category', 'allowance');
            })
            ->sum('amount');

        $perquisiteTaxColumn = $taxRegime === 'old' ? 'taxable_old_regime' : 'taxable_new_regime';

        $taxablePerquisites = EmployeePerquisiteAssignment::where('employee_id', $employeeId)
            ->where('is_active', true)
            ->whereHas('definition', function ($query) use ($perquisiteTaxColumn) {
                $query->where($perquisiteTaxColumn, true);
            })
            ->sum('assigned_amount');

        return (float) max(0, $grossEarning + $taxableAllowances + $taxablePerquisites);
    }
}
