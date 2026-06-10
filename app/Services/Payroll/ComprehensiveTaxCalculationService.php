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

    public function calculateProjectionFromAnnual(Employee $employee, $projectedAnnualSalary, $ytdTaxDeducted, $remainingMonths, $monthYear = null, $fyStart = null, $fyEnd = null)
    {
        $regime = $employee->tax_regime ?? 'new';
        $companyId = $employee->company_id;

        $payrollMonth = $monthYear ? \Carbon\Carbon::parse($monthYear) : now();

        if (!$fyStart || !$fyEnd) {
            $fyStart = \Carbon\Carbon::parse($payrollMonth->year . '-04-01');
            if ($payrollMonth->month < 4) {
                $fyStart = \Carbon\Carbon::parse(($payrollMonth->year - 1) . '-04-01');
            }
            $fyEnd = $fyStart->copy()->addYear()->subDay(); // March 31
        }

        $financialYearStr = $fyStart->year . '-' . $fyEnd->year;
        $financialYear = $financialYearStr;

        // 1. Previous Employer Income
        $previousEmployerGross = 0;
        $previousEmployerTds = 0;
        $previousEmployerExemptions = 0;
        $previousEmployerProfessionalTax = 0;

        $previousIncomes = DB::table('employee_previous_employer_incomes')
            ->where('employee_id', $employee->id)
            ->where('status', 'approved')
            ->get();

        $previousEmployerProrationDetails = [];

        foreach ($previousIncomes as $pe) {
            $peStart = \Carbon\Carbon::parse($pe->start_date);
            $peEnd = \Carbon\Carbon::parse($pe->end_date);

            // Check if it overlaps the current FY
            $overlapStart = $peStart->max($fyStart);
            $overlapEnd = $peEnd->min($fyEnd);

            if ($overlapStart->lessThanOrEqualTo($overlapEnd)) {
                $totalDays = $peStart->diffInDays($peEnd) + 1;
                $overlapDays = $overlapStart->diffInDays($overlapEnd) + 1;

                if ($totalDays <= 0) {
                    $totalDays = 1;
                }

                $ratio = min(1, $overlapDays / $totalDays);

                $proratedGross = round($pe->gross_salary * $ratio, 2);
                $proratedTds = round($pe->tds_deducted * $ratio, 2);
                $proratedExemptions = round($pe->exemptions * $ratio, 2);
                $proratedPT = round($pe->professional_tax * $ratio, 2);

                \Log::info('--- Previous Employer Proration Debug ---', [
                    'employee_id' => $employee->id,
                    'pe_start' => $pe->start_date,
                    'pe_end' => $pe->end_date,
                    'fy_start' => $fyStart->toDateString(),
                    'fy_end' => $fyEnd->toDateString(),
                    'total_days' => $totalDays,
                    'overlap_days' => $overlapDays,
                    'ratio' => $ratio,
                    'original_gross' => $pe->gross_salary,
                    'prorated_gross' => $proratedGross,
                    'original_tds' => $pe->tds_deducted,
                    'prorated_tds' => $proratedTds,
                ]);

                $previousEmployerGross += $proratedGross;
                $previousEmployerTds += $proratedTds;
                $previousEmployerExemptions += $proratedExemptions;
                $previousEmployerProfessionalTax += $proratedPT;

                $previousEmployerProrationDetails[] = [
                    'start_date' => $pe->start_date,
                    'end_date' => $pe->end_date,
                    'overlap_start' => $overlapStart->toDateString(),
                    'overlap_end' => $overlapEnd->toDateString(),
                    'total_days' => $totalDays,
                    'overlap_days' => $overlapDays,
                    'ratio' => $ratio,
                    'original_gross' => $pe->gross_salary,
                    'prorated_gross' => $proratedGross,
                    'original_tds' => $pe->tds_deducted,
                    'prorated_tds' => $proratedTds,
                ];
            }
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
            'previous_employer_proration_details' => $previousEmployerProrationDetails,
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

        \Log::info('--- Comprehensive Tax Aggregation Debug ---', [
            'employee_id' => $employee->id,
            'projected_current_salary' => $projectedAnnualSalary,
            'net_previous_employer_taxable' => $previousEmployerTaxable,
            'total_annual_slab_gross' => $totalAnnualSlabGross,
            'current_ytd_tds' => $ytdTaxDeducted,
            'previous_employer_tds' => $previousEmployerTds,
            'total_ytd_tds_combined' => $totalYtdTds,
            'remaining_months' => $remainingMonths,
            'calculated_monthly_tds' => $taxBreakdown['monthly_tds'] ?? 0,
        ]);

        return $taxBreakdown;
    }
}
