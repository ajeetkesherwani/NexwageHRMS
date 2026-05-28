<?php

namespace App\Services\Payroll;

use App\Models\Employee;
use App\Models\EmployeeTaxDeclaration;
use App\Models\EmployeePreviousEmployerIncome;

class ComprehensiveTaxCalculationService
{
    protected $taxService;

    public function __construct(TaxService $taxService)
    {
        $this->taxService = $taxService;
    }

    /**
     * Calculate comprehensive tax projection for an employee.
     * 
     * @param Employee $employee
     * @param float $currentMonthTaxableSalary
     * @param float $ytdTaxDeducted
     * @param int $remainingMonths
     * @return array
     */
    public function calculateProjection(Employee $employee, $currentMonthTaxableSalary, $ytdTaxDeducted, $remainingMonths)
    {
        // 1. Current Employer Projected Salary
        $projectedSalary = $currentMonthTaxableSalary * $remainingMonths;
        // In a real scenario, we might also add YTD salary. If $currentMonthTaxableSalary represents 
        // the average monthly or if YTD is handled outside, we just use it.
        // Assuming $currentMonthTaxableSalary * 12 is the annual if we are at month 1, 
        // or $ytdSalary + ($currentMonthTaxableSalary * $remainingMonths)
        // For now, we expect the caller to pass the annualized or projected remaining.
        // Let's assume the caller passes the FULL projected annual salary from current employer in $currentMonthTaxableSalary if $remainingMonths=12,
        // Wait, DeductionCalculationService usually does: 
        // $annualGross = $taxableSalary * 12; 
        // So we will expect $projectedAnnualSalary as a parameter instead of current month.
        
        // Let's adjust parameters:
        return $this->calculateProjectionFromAnnual($employee, $currentMonthTaxableSalary, $ytdTaxDeducted, $remainingMonths);
    }

    public function calculateProjectionFromAnnual(Employee $employee, $projectedAnnualSalary, $ytdTaxDeducted, $remainingMonths)
    {
        $regime = $employee->tax_regime ?? 'new';

        // 2. Previous Employer Income
        $previousEmployerGross = 0;
        $previousEmployerTds = 0;
        $previousEmployerExemptions = 0;
        $previousEmployerProfessionalTax = 0;

        $previousIncomes = EmployeePreviousEmployerIncome::where('employee_id', $employee->id)
            ->where('status', 'approved')
            ->get();

        foreach ($previousIncomes as $pe) {
            $previousEmployerGross += $pe->gross_salary;
            $previousEmployerTds += $pe->tds_deducted;
            $previousEmployerExemptions += $pe->exemptions;
            $previousEmployerProfessionalTax += $pe->professional_tax;
        }

        // Net previous employer taxable salary
        $previousEmployerTaxable = max(0, $previousEmployerGross - $previousEmployerExemptions - $previousEmployerProfessionalTax);

        // 3. Additional Declared Incomes & Deductions
        $declarations = EmployeeTaxDeclaration::where('employee_id', $employee->id)
            ->where('status', 'approved')
            ->get();

        $additionalIncome = 0;
        $housePropertyLoss = 0;
        $deductions80C = 0;
        $otherDeductions = 0;

        foreach ($declarations as $dec) {
            $amount = (float) $dec->declared_amount;
            
            if (in_array($dec->income_type, ['pgbp', 'capital_gains', 'other_income'])) {
                $additionalIncome += $amount;
            } elseif ($dec->income_type === 'house_property') {
                // Can be positive or negative
                if ($amount < 0) {
                    $housePropertyLoss += abs($amount);
                } else {
                    $additionalIncome += $amount;
                }
            } elseif (in_array($dec->income_type, ['80c', '80ccc', '80ccd1'])) {
                $deductions80C += $amount;
            } else {
                // Other deductions like 80D, 24b, etc.
                $otherDeductions += $amount;
            }
        }

        // 4. Aggregate Gross Income
        $totalAnnualGross = $projectedAnnualSalary + $previousEmployerTaxable + $additionalIncome;

        // Apply House Property Loss (max 2L in Old Regime)
        if ($regime === 'old' && $housePropertyLoss > 0) {
            $allowableLoss = min($housePropertyLoss, 200000);
            $totalAnnualGross = max(0, $totalAnnualGross - $allowableLoss);
        }

        // 5. Total YTD TDS
        $totalYtdTds = $ytdTaxDeducted + $previousEmployerTds;

        // 6. Calculate via Tax Service
        $taxBreakdown = $this->taxService->calculateTDS(
            $totalAnnualGross,
            $totalYtdTds,
            $remainingMonths,
            $regime,
            $deductions80C,
            $otherDeductions
        );

        // Attach additional info
        $taxBreakdown['breakdown'] = [
            'projected_salary' => $projectedAnnualSalary,
            'previous_employer_taxable' => $previousEmployerTaxable,
            'additional_income' => $additionalIncome,
            'house_property_loss_applied' => ($regime === 'old') ? min($housePropertyLoss, 200000) : 0,
            'previous_employer_tds' => $previousEmployerTds
        ];

        return $taxBreakdown;
    }
}
