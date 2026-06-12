<?php

namespace App\Services\Payroll;

use App\Models\EmployeeSalaryStructure;
use App\Models\EmployeePerquisiteAssignment;
use App\Models\SalaryBasic;
use App\Models\SalaryDeduction;

class GrossEarningService
{
    public function __construct(
        protected EmployeeSalaryPackageService $salaryPackage
    ) {}

    public function calculateGrossEarning(int $employeeId, ?string $monthYear = null): float
    {
        return $this->resolve($employeeId, $monthYear)['total'];
    }

    public function resolve(int $employeeId, ?string $monthYear = null): array
    {
        $monthYear = $monthYear ?: PayrollMonthYearHelper::formatFromDate(now());

        $salaryBasic = $this->salaryPackage->salaryBasicForMonth($employeeId, $monthYear);
        $basicSalary = $salaryBasic ? (float) $salaryBasic->basic_salary : 0.0;

        $hra = $salaryBasic ? (float) ($salaryBasic->hra_amount ?? 0) : 0.0;
        if ($hra <= 0 && $basicSalary > 0) {
            $hra = SalaryBasic::suggestedMonthlyHra($salaryBasic?->hra_city_type, $basicSalary);
        }

        $lop = (float) SalaryDeduction::where('employee_id', $employeeId)
            ->where('month_year', $monthYear)
            ->sum('deduction_amount');

        $nonTaxableAllowances = (float) EmployeeSalaryStructure::where('employee_id', $employeeId)
            ->where('is_active', true)
            ->whereHas('salaryComponent', function ($query) {
                $query->where('is_taxable', false)
                      ->where('category', 'allowance');
            })
            ->sum('amount');

        $nonTaxablePerquisites = (float) EmployeePerquisiteAssignment::where('employee_id', $employeeId)
            ->where('is_active', true)
            ->whereHas('definition', function ($query) {
                $query->where('taxable_new_regime', false)
                      ->where('taxable_old_regime', false);
            })
            ->sum('assigned_amount');

        $firstDate = PayrollMonthYearHelper::toFirstDate($monthYear);
        $otherPayments = (float) \App\Models\SalaryOtherPayment::where('employee_id', $employeeId)
            ->where(function ($q) use ($monthYear, $firstDate) {
                $q->where('month_year', $monthYear)
                    ->orWhere(function ($q2) use ($firstDate) {
                        $q2->whereNotNull('first_date')->whereDate('first_date', '<=', $firstDate);
                    });
            })
            ->sum('other_payment_amount');

        $total = $basicSalary + $hra + $nonTaxableAllowances + $nonTaxablePerquisites + $otherPayments - $lop;

        // Debug logging for gross earnings calculation
        \Log::debug('💰 GROSS EARNINGS CALCULATION DEBUG', [
            'employee_id' => $employeeId,
            'month_year' => $monthYear,
            '---COMPONENT_BREAKDOWN---' => [
                'basic_salary' => $basicSalary,
                'hra' => $hra,
                'hra_notes' => $hra > 0 ? 'Auto-calculated based on city type' : 'From salary_basic record',
                'non_taxable_allowances' => $nonTaxableAllowances,
                'non_taxable_perquisites' => $nonTaxablePerquisites,
                'other_payments' => $otherPayments,
                'lop_deduction' => $lop,
            ],
            '---CALCULATION_FORMULA---' => 'Basic + HRA + Non-Taxable_Allowances + Non-Taxable_Perquisites + Other_Payments - LOP',
            '---DETAILED_CALCULATION---' => "{$basicSalary} + {$hra} + {$nonTaxableAllowances} + {$nonTaxablePerquisites} + {$otherPayments} - {$lop} = {$total}",
            'FINAL_GROSS_EARNINGS' => round($total, 2),
        ]);

        return [
            'month_year' => $monthYear,
            'basic' => round($basicSalary, 2),
            'hra' => round($hra, 2),
            'non_taxable_allowances' => round($nonTaxableAllowances, 2),
            'non_taxable_perquisites' => round($nonTaxablePerquisites, 2),
            'other_payments' => round($otherPayments, 2),
            'lop' => round($lop, 2),
            'total' => (float) max(0, round($total, 2)),
        ];
    }
}
