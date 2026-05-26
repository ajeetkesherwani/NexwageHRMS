<?php

namespace App\Services\Payroll;

use App\Models\SalaryBasic;
use App\Models\EmployeeSalaryStructure;
use App\Models\EmployeePerquisiteAssignment;
use App\Models\SalaryDeduction;
use Carbon\Carbon;

class GrossEarningService
{
    /**
     * Calculate monthly gross earning based on employee ID.
     *
     * Gross Earning = Basic salary + HRA + Non-taxable Allowances + Non-taxable Perquisites - LOP
     *
     * @param int $employeeId
     * @param string|null $monthYear Format: 'Y-m'. Defaults to current month.
     * @return float
     */
    public function calculateGrossEarning(int $employeeId, ?string $monthYear = null): float
    {
        $monthYear = $monthYear ?: Carbon::now()->format('Y-m');

        // 1. Fetch Basic Salary, and HRA
        $salaryBasic = SalaryBasic::where('employee_id', $employeeId)
            ->where('month_year', $monthYear)
            ->first();

        $basicSalary = $salaryBasic->basic_salary ?? 0;
        $hra = $salaryBasic->hra_amount ?? 0;

        // 2. Fetch LOP from SalaryDeduction for the current month
        $lop = SalaryDeduction::where('employee_id', $employeeId)
            ->where('month_year', $monthYear)
            ->sum('deduction_amount');

        // 2. Fetch Non-Taxable Allowances from EmployeeSalaryStructure
        $nonTaxableAllowances = EmployeeSalaryStructure::where('employee_id', $employeeId)
            ->where('is_active', true)
            ->whereHas('salaryComponent', function ($query) {
                $query->where('is_taxable', false)
                      ->where('category', 'allowance');
            })
            ->sum('amount');

        // 3. Fetch Non-Taxable Perquisites from EmployeePerquisiteAssignment
        $nonTaxablePerquisites = EmployeePerquisiteAssignment::where('employee_id', $employeeId)
            ->where('is_active', true)
            ->whereHas('definition', function ($query) {
                $query->where('taxable_new_regime', false)
                      ->where('taxable_old_regime', false);
            })
            ->sum('assigned_amount');

        // 4. Calculate Gross Earning
        $grossEarning = $basicSalary + $hra + $nonTaxableAllowances + $nonTaxablePerquisites - $lop;

        // Ensure the gross earning does not go below zero
        return (float) max(0, $grossEarning);
    }
}

