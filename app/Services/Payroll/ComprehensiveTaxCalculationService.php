<?php

namespace App\Services\Payroll;

use App\Models\Employee;
use App\Models\EmployeeTaxDeclaration;
use Illuminate\Support\Facades\DB;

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
        return $this->calculateProjectionFromAnnual($employee, $currentMonthTaxableSalary, $ytdTaxDeducted, $remainingMonths);
    }

    public function calculateProjectionFromAnnual(Employee $employee, $projectedAnnualSalary, $ytdTaxDeducted, $remainingMonths)
    {
        $regime = $employee->tax_regime ?? 'new';
        $companyId = $employee->company_id;
        // In a real scenario, determine FY dynamically based on payroll month
        $financialYear = '2024-2025';

        // 1. Previous Employer Income
        $previousEmployerGross = 0;
        $previousEmployerTds = 0;
        $previousEmployerExemptions = 0;
        $previousEmployerProfessionalTax = 0;

        $previousIncomes = DB::table('employee_previous_employer_incomes')
            ->where('employee_id', $employee->id)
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

        // 2. House Property
        $houseProperties = DB::table('employee_house_property')
            ->where('employee_id', $employee->id)
            ->where('status', 'approved')
            ->get();

        $housePropertyIncome = 0;
        $housePropertyLoss = 0;

        foreach ($houseProperties as $hp) {
            $nav = $hp->gross_rent - $hp->municipal_taxes;
            $stdDed = $hp->property_type === 'let_out' ? ($nav * 0.3) : 0;
            $income = $nav - $stdDed - $hp->loan_interest;
            if ($income < 0) {
                $housePropertyLoss += abs($income);
            } else {
                $housePropertyIncome += $income;
            }
        }

        // 3. Other Incomes & Declarations (80C etc)
        $otherIncomes = DB::table('employee_other_income')
            ->where('employee_id', $employee->id)
            ->where('status', 'approved')
            ->get();

        $additionalSlabIncome = 0;
        foreach ($otherIncomes as $oi) {
            $additionalSlabIncome += $oi->amount;
        }

        // Deductions (80C, etc. from legacy table for now, or repurposed)
        $declarations = EmployeeTaxDeclaration::where('employee_id', $employee->id)
            ->where('status', 'approved')
            ->get();

        $deductions80C = 0;
        $otherDeductions = 0;

        foreach ($declarations as $dec) {
            $amount = (float) $dec->declared_amount;
            if (in_array($dec->income_type, ['80c', '80ccc', '80ccd1'])) {
                $deductions80C += $amount;
            } else {
                $otherDeductions += $amount;
            }
        }

        // 4. Capital Gains / Special Rates
        $capitalGains = DB::table('employee_capital_gains')
            ->where('employee_id', $employee->id)
            ->where('status', 'approved')
            ->get();

        $specialIncomes = [];
        foreach ($capitalGains as $cg) {
            if (!isset($specialIncomes[$cg->type])) {
                $specialIncomes[$cg->type] = 0;
            }
            $specialIncomes[$cg->type] += $cg->amount;
        }

        // dump($projectedAnnualSalary, $previousEmployerTaxable, $housePropertyIncome, $additionalSlabIncome, "Total Annual Slab Gross", );
        // 5. Aggregate Gross Slab Income
        $totalAnnualSlabGross = $projectedAnnualSalary + $previousEmployerTaxable + $housePropertyIncome + $additionalSlabIncome;

        // Apply House Property Loss setoff (max 2L in Old Regime)
        if ($regime === 'old' && $housePropertyLoss > 0) {
            $allowableLoss = min($housePropertyLoss, 200000);
            $totalAnnualSlabGross = max(0, $totalAnnualSlabGross - $allowableLoss);
        }

        // 6. Total YTD TDS
        $totalYtdTds = $ytdTaxDeducted + $previousEmployerTds;

        // 7. Calculate via Tax Service
        $taxBreakdown = $this->taxService->calculateTDS(
            $totalAnnualSlabGross,
            $totalYtdTds,
            $remainingMonths,
            $regime,
            $deductions80C,
            $otherDeductions,
            $specialIncomes,
            $companyId,
            $financialYear
        );

        // 8. Attach detailed debug info
        $taxBreakdown['breakdown'] = [
            'projected_salary' => $projectedAnnualSalary,
            'previous_employer_taxable' => $previousEmployerTaxable,
            'previous_employer_details' => $previousIncomes,
            'house_property_income' => $housePropertyIncome,
            'house_property_loss_applied' => ($regime === 'old') ? min($housePropertyLoss, 200000) : 0,
            'house_property_details' => $houseProperties,
            'additional_slab_income' => $additionalSlabIncome,
            'additional_slab_income_details' => $otherIncomes,
            'previous_employer_tds' => $previousEmployerTds,
            'deductions_80c' => $deductions80C,
            'other_deductions' => $otherDeductions,
            'declarations_details' => $declarations,
            'capital_gains_details' => $capitalGains,
            'total_annual_slab_gross' => $totalAnnualSlabGross,
            'total_ytd_tds' => $totalYtdTds,
        ];

        // dump('Comprehensive Aggregation Debug:', $taxBreakdown['breakdown']);

        return $taxBreakdown;
    }
}
