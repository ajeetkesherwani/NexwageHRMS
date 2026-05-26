<?php

namespace App\Services\Payroll;

use App\Models\SalaryBasic;
use App\Models\EmployeeSalaryStructure;
use App\Models\EmployeePerquisiteAssignment;
use App\Models\SalaryDeduction;
use Carbon\Carbon;

class GrossEarningService
{
    public function calculateGrossEarning(int $employeeId, ?string $monthYear = null): float
    {
        $monthYear = $monthYear ?: Carbon::now()->format('Y-m');

        $salaryBasic = SalaryBasic::where('employee_id', $employeeId)
            ->where('month_year', $monthYear)
            ->first();

        $basicSalary = $salaryBasic->basic_salary ?? 0;
        $hra = $salaryBasic->hra_amount ?? 0;

        $lop = SalaryDeduction::where('employee_id', $employeeId)
            ->where('month_year', $monthYear)
            ->sum('deduction_amount');

        $nonTaxableAllowances = EmployeeSalaryStructure::where('employee_id', $employeeId)
            ->where('is_active', true)
            ->whereHas('salaryComponent', function ($query) {
                $query->where('is_taxable', false)
                      ->where('category', 'allowance');
            })
            ->sum('amount');

        $nonTaxablePerquisites = EmployeePerquisiteAssignment::where('employee_id', $employeeId)
            ->where('is_active', true)
            ->whereHas('definition', function ($query) {
                $query->where('taxable_new_regime', false)
                      ->where('taxable_old_regime', false);
            })
            ->sum('assigned_amount');

        $grossEarning = $basicSalary + $hra + $nonTaxableAllowances + $nonTaxablePerquisites - $lop;

        return (float) max(0, $grossEarning);
    }
}
