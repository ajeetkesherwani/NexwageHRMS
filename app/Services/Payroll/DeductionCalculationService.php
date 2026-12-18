<?php

namespace App\Services\Payroll;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\PayrollBatch;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class DeductionCalculationService
{
    public const OTHER_DEDUCTION_CODES = [
        'UNIFORM_CHARGES',
        'FOOD_RECOVERY',
        'NOTICE_PERIOD_RECOVERY',
    ];

    public function __construct(
        protected StatutoryService $statutoryService,
        protected TaxService $taxService,
        protected LoanService $loanService,
        protected TaxableSalaryService $taxableSalaryService,
        protected ComprehensiveTaxCalculationService $comprehensiveTaxService
    ) {
    }

    public function calculate(
        Employee $employee,
        PayrollBatch $batch,
        float $basicSalary,
        float $grossEarnings,
        Collection $structures,
        float $ytdTaxDeducted,
        int $remainingMonths,
        string $monthYear,
        bool $dryRun = false,
        ?array $employeeContext = null,
        float $variableTaxableTotal = 0.0
    ): array {
        $warnings = [];
        $context = $employeeContext ?? [];
        $regime = $employee->tax_regime ?? 'new';
        $months = max(1, $remainingMonths);

        $pfBase = $this->earningBase($structures, 'is_pf_applicable', $basicSalary, $context);
        if ($pfBase <= 0 && !empty($context['basic_salary'])) {
            $pfBase = (float) $context['basic_salary'];
        }

        $esiBase = $this->earningBase($structures, 'is_esic_applicable', $grossEarnings, $context);
        $ptBase = $this->earningBase($structures, 'is_pt_applicable', $grossEarnings, $context);

        $attendance = $context['statutory_attendance'] ?? null;
        $pfBaseFull = (float) ($context['unprorated_pf_base'] ?? $pfBase);
        $esiBaseFull = (float) ($context['unprorated_esi_base'] ?? $esiBase);

        $pfBaseForCalc = $pfBaseFull;
        $esiBaseForCalc = $esiBaseFull;

        $pf = $this->statutoryService->calculatePF($pfBaseForCalc, $employee);
        if ($attendance && ($employee->pf_deduct_lop ?? false)) {
            $pf = $this->statutoryService->applyLopProration(
                $pf,
                (float) $attendance['paid_days'],
                (float) $attendance['working_days']
            );
        }
        if ($employee->pf_enabled && empty(trim((string) $employee->uan_number))) {
            $warnings[] = __('UAN number is required when PF is enabled for employee :name.', ['name' => $employee->full_name]);
        }

        $esiEligible = $this->statutoryService->isEligibleForESI($employee, $esiBaseFull, $batch);
        $esi = 0.0;
        if ($employee->esi_enabled ?? true) {
            $esi = $this->statutoryService->calculateESI($esiBaseForCalc, $esiEligible);
            if ($attendance && ($employee->esi_deduct_lop ?? false)) {
                $esi = $this->statutoryService->applyLopProration(
                    $esi,
                    (float) $attendance['paid_days'],
                    (float) $attendance['working_days']
                );
            }
            if ($esi > 0 && empty(trim((string) $employee->esic_number))) {
                $warnings[] = __('ESIC number is recommended when ESI deduction applies for :name.', ['name' => $employee->full_name]);
            }
        }

        $ptState = $this->statutoryService->normalizePtState(
            $context['professional_tax_state'] ?? $employee->professional_tax_state
        );

        $pt = 0.0;
        if ($employee->is_pt_applicable ?? true) {
            $pt = $this->statutoryService->calculatePT($ptBase, $ptState, (int) $employee->company_id);
        }

        $lopAmount = (float) ($context['statutory_attendance']['lop_amount'] ?? 0);

        $monthlyTaxable = $this->taxableSalaryService->calculateTaxableSalary(
            $employee->id,
            $monthYear,
            $regime,
            $lopAmount
        );

        $standardMonthlyTaxable = $this->taxableSalaryService->calculateTaxableSalary(
            $employee->id,
            $monthYear,
            $regime,
            0.0
        );

        $taxableBeforePT = $monthlyTaxable;

        // Deduct PT from taxable salary (Section 16(iii)) only for old regime
        if ($regime === 'old') {
            $monthlyTaxable = max(0, $monthlyTaxable - $pt);
            $standardMonthlyTaxable = max(0, $standardMonthlyTaxable - $pt);
        }

        // Fetch branch financial year
        $fyRecord = \App\Models\FinancialYear::where('company_id', $employee->company_id)
            ->where('is_current', 1)
            ->first();

        if ($fyRecord && $fyRecord->start_date && $fyRecord->end_date) {
            $fyStart = Carbon::parse($fyRecord->start_date);
            $fyEnd = Carbon::parse($fyRecord->end_date);
        } else {
            $currentDate = Carbon::parse($monthYear);
            $fyStartMonth = 4; // April fallback
            $fyStart = $currentDate->copy()->month($fyStartMonth)->startOfMonth();
            if ($currentDate->month < $fyStartMonth) {
                $fyStart->subYear();
            }
            $fyEnd = $fyStart->copy()->addYears(1)->subDays(1);
        }
        
        $joiningDate = $fyStart;
        if (!empty($employee->joining_date) && strpos($employee->joining_date, '0000') === false && strpos($employee->joining_date, '-0001') === false) {
            try {
                $joiningDate = Carbon::parse($employee->joining_date);
            } catch (\Exception $e) {
                // fallback to $fyStart if parsing fails
            }
        }
        
        $calcStart = $joiningDate->greaterThan($fyStart) ? $joiningDate : $fyStart;
        $currentMonthStart = Carbon::parse($monthYear)->startOfMonth();
        $calcStartMonth = $calcStart->copy()->startOfMonth();
        $fyEndMonth = $fyEnd->copy()->startOfMonth();
        $effectiveStartMonth = $currentMonthStart->greaterThan($calcStartMonth) ? $currentMonthStart : $calcStartMonth;
        if ($effectiveStartMonth->lessThanOrEqualTo($fyEndMonth)) {
            $activeRemainingMonths = max(1, (int) $effectiveStartMonth->diffInMonths($fyEndMonth) + 1);
            $months = min($months, $activeRemainingMonths);
        }

        // Fetch YTD actual earnings from locked payroll records for past months in current FY
        $pastPayrollItems = \App\Models\PayrollBatchItem::where('employee_id', $employee->id)
            ->whereHas('batch', function ($q) use ($batch) {
                if ($batch->financial_year_id) {
                    $q->where('financial_year_id', $batch->financial_year_id)->where('status', 'locked');
                }
            })->get();

        $ytdActualEarnings = 0.0;
        if ($pastPayrollItems->count() > 0) {
            foreach ($pastPayrollItems as $item) {
                // Approximate monthly taxable gross from locked payrolls (Gross Earnings - LOP - PT if present)
                $ptDeducted = $item->statutory_breakdown['PT']['amount'] ?? 0;
                $lopDeducted = $item->lop_amount ?? 0;
                $ytdActualEarnings += max(0, $item->gross_earnings - $lopDeducted - $ptDeducted);
            }
        }
        
        $futureMonths = max(0, $months - 1);
        $projectedCurrentEmployerSalary = $ytdActualEarnings + $monthlyTaxable + ($standardMonthlyTaxable * $futureMonths);

        // 🔍 DEBUG: Log projected annual salary calculation
        \Log::debug('📊 PROJECTED ANNUAL SALARY CALCULATION - STEP 1', [
            'employee_id' => $employee->id,
            'month_year' => $monthYear,
            '---TAXABLE_SALARY_COMPONENTS---' => [
                'taxable_salary_before_pt' => $taxableBeforePT,
                'pt_deduction' => $pt,
                'monthly_taxable_after_pt' => $monthlyTaxable,
                'standard_monthly_taxable' => $standardMonthlyTaxable,
            ],
            '---PROJECTION_CALCULATION---' => [
                'has_ytd_history' => $pastPayrollItems->count() > 0,
                'ytd_locked_payroll_items' => $pastPayrollItems->count(),
                'ytd_actual_earnings' => $ytdActualEarnings,
                'current_month_taxable' => $monthlyTaxable,
                'future_months_to_project' => $futureMonths,
                'standard_monthly_taxable' => $standardMonthlyTaxable,
            ],
            '---FORMULA---' => "YTD_Actual_Earnings + Current_Month_Taxable + (Standard_Monthly_Taxable × Future_Months)",
            '---CALCULATION---' => "{$ytdActualEarnings} + {$monthlyTaxable} + ({$standardMonthlyTaxable} × {$futureMonths}) = {$projectedCurrentEmployerSalary}",
            'PROJECTED_CURRENT_EMPLOYER_SALARY' => $projectedCurrentEmployerSalary,
        ]);

        $previousVariableIncome = \App\Models\EmployeeVariableTaxAudit::where('employee_id', $employee->id)
            ->where('financial_year_id', $batch->financial_year_id)
            ->sum('variable_taxable_total');

        $totalVariableIncomeForFY = $previousVariableIncome + $variableTaxableTotal;
        $projectedCurrentEmployerSalary += $totalVariableIncomeForFY;

        // 🔍 DEBUG: After adding variable income
        \Log::debug('📊 PROJECTED ANNUAL SALARY CALCULATION - STEP 2 (After Variable Income)', [
            'employee_id' => $employee->id,
            'previous_variable_income_fy' => $previousVariableIncome,
            'current_variable_taxable' => $variableTaxableTotal,
            'total_variable_income_fy' => $totalVariableIncomeForFY,
            'projected_salary_before_variable' => $projectedCurrentEmployerSalary - $totalVariableIncomeForFY,
            'projected_salary_after_variable' => $projectedCurrentEmployerSalary,
        ]);

        $advanceTaxOnVariable = 0.0;
        if ($variableTaxableTotal > 0) {
            $advanceTaxOnVariable = round($variableTaxableTotal * 0.30, 2);
        }

        $ytdTaxDeductedForProjection = $ytdTaxDeducted + $advanceTaxOnVariable;

        $taxBreakdown = $this->comprehensiveTaxService->calculateProjectionFromAnnual(
            $employee,
            $projectedCurrentEmployerSalary,
            $ytdTaxDeductedForProjection,
            $months,
            $monthYear,
            $fyStart,
            $fyEnd
        );

        $tds = $taxBreakdown['monthly_tds'] + $advanceTaxOnVariable;
        $projectedAnnualTaxable = $taxBreakdown['taxable_income'];
        $totalAnnualTax = $taxBreakdown['total_annual_tax'];



        $loan = $dryRun
            ? (float) $this->loanService->getEmiDeductionAmount($employee->id)
            : (float) $this->loanService->processDeduction($employee->id, $monthYear);

        $latePenalty = $this->calculateLatePenalty($employee, $monthYear, $structures);
        [$other, $structureDeductions] = $this->structureDeductions($structures);
        $otherTotal = round(array_sum(array_column($other, 'amount')), 2);
        $structureTotal = round(array_sum(array_column($structureDeductions, 'amount')), 2);

        $total = round($pf + $esi + $pt + $tds + $loan + $latePenalty + $otherTotal + $structureTotal, 2);

        $statutory = [
            'PF' => [
                'name' => __('Provident Fund'),
                'amount' => $pf,
                'enabled' => (bool) ($employee->pf_enabled ?? true),
            ],
            'ESI' => [
                'name' => __('Employee State Insurance'),
                'amount' => $esi,
                'enabled' => (bool) ($employee->esi_enabled ?? true),
                'eligible' => $esiEligible,
            ],
            'PT' => [
                'name' => __('Professional Tax'),
                'amount' => $pt,
                'state' => $ptState,
                'hra_city_type' => $context['hra_residence_city_type'] ?? $employee->hra_residence_city_type,
            ],
            'TDS' => [
                'name' => __('Income Tax (TDS)'),
                'amount' => $tds,
                'regime' => $regime,
                'monthly_taxable_salary' => $monthlyTaxable,
                'projected_annual_taxable' => $projectedAnnualTaxable,
            ],
        ];

        $statutory['DEDUCTION_SUMMARY'] = [
            'name' => __('Total Deduction'),
            'amount' => $total,
            'breakdown' => [
                'pf' => $pf,
                'esi' => $esi,
                'pt' => $pt,
                'tds' => $tds,
                'loan' => $loan,
                'late_penalty' => $latePenalty,
                'other' => $otherTotal,
                'structure' => $structureTotal,
            ],
        ];

        $deductions = [];
        if ($loan > 0) {
            $deductions['LOAN'] = ['name' => __('Loan Recovery'), 'amount' => $loan];
        }
        if ($latePenalty > 0) {
            $deductions['LATE_PENALTY'] = ['name' => __('Late Penalty'), 'amount' => $latePenalty];
        }
        foreach (array_merge($other, $structureDeductions) as $code => $row) {
            $deductions[$code] = $row;
        }

        return [
            'pf' => $pf,
            'esi' => $esi,
            'pt' => $pt,
            'tds' => $tds,
            'loan' => $loan,
            'late_penalty' => $latePenalty,
            'other' => $other,
            'other_total' => $otherTotal,
            'structure_deductions' => $structureDeductions,
            'structure_deductions_total' => $structureTotal,
            'total' => $total,
            'statutory' => $statutory,
            'deductions' => $deductions,
            'employer_statutory' => $this->applyEmployerLopIfNeeded(
                $this->statutoryService->calculateEmployerContributions(
                    $pfBaseForCalc,
                    $esiBaseForCalc,
                    $employee,
                    $batch,
                    $esiEligible
                ),
                $employee,
                $attendance
            ),
            'warnings' => $warnings,
            'monthly_taxable_salary' => $monthlyTaxable,
            'projected_annual_taxable' => $projectedAnnualTaxable,
            'total_annual_tax' => $totalAnnualTax,
            'tax_breakdown_json' => json_encode($taxBreakdown),
            'advance_tax_on_variable' => $advanceTaxOnVariable,
            'adjusted_monthly_tds' => $taxBreakdown['monthly_tds'],
        ];
    }

    protected function applyEmployerLopIfNeeded(array $employer, Employee $employee, ?array $attendance): array
    {
        if (!$attendance) {
            return $employer;
        }

        $paid = (float) $attendance['paid_days'];
        $working = (float) $attendance['working_days'];

        if ($employee->pf_deduct_lop ?? false) {
            foreach (['pf_employer', 'eps_employer', 'epf_employer'] as $key) {
                $employer[$key] = $this->statutoryService->applyLopProration((float) $employer[$key], $paid, $working);
            }
        }

        if ($employee->esi_deduct_lop ?? false) {
            $employer['esi_employer'] = $this->statutoryService->applyLopProration(
                (float) $employer['esi_employer'],
                $paid,
                $working
            );
        }

        return $employer;
    }

    public function resolveEarningBase(Collection $structures, string $flag, float $fallback, array $context = []): float
    {
        return $this->earningBase($structures, $flag, $fallback, $context);
    }

    protected function earningBase(Collection $structures, string $flag, float $fallback, array $context = []): float
    {
        $sum = 0.0;

        if (isset($context['earnings'])) {
            foreach ($context['earnings'] as $code => $earning) {
                $source = $earning['source'] ?? '';
                if ($source === 'salary_basic') {
                    if ($flag === 'is_pf_applicable' && $code === 'BASIC') {
                        $sum += (float) $earning['calculated_amount'];
                    } elseif ($flag === 'is_esic_applicable') {
                        $sum += (float) $earning['calculated_amount'];
                    }
                } elseif ($source === 'salary_structure' || $source === 'salary_allowance') {
                    if (!empty($earning[$flag])) {
                        $sum += (float) $earning['calculated_amount'];
                    }
                } elseif ($source === 'other_payment' && $flag === 'is_esic_applicable') {
                    // $sum += (float) $earning['calculated_amount'];
                }
            }
        } else {
            // Fallback for when context earnings are missing (e.g. tests or legacy calls)
            $sum = $structures
                ->filter(function ($s) use ($flag) {
                    if (!$s->salaryComponent || $s->salaryComponent->type !== 'earning') {
                        return false;
                    }
                    if ($flag === 'is_esic_applicable' && $s->is_esic_applicable !== null) {
                        return (bool) $s->is_esic_applicable;
                    }
                    return (bool) $s->salaryComponent->{$flag};
                })
                ->sum(fn($s) => (float) $s->amount);
        }

        if (isset($context['earnings'])) {
            return $sum > 0 ? round($sum, 2) : $fallback;
        }

        // Fallback behavior for when context earnings are missing
        return $sum > 0 ? round($sum, 2) : $fallback;
    }

    protected function structureDeductions(Collection $structures): array
    {
        $otherCodes = array_map('strtoupper', self::OTHER_DEDUCTION_CODES);
        $skip = array_merge($otherCodes, ['LATE_PENALTY', 'LOAN_EMI', 'LOAN']);

        $other = [];
        $structure = [];

        foreach ($structures->where('salaryComponent.type', 'deduction') as $struct) {
            $code = strtoupper((string) $struct->salaryComponent->code);
            $amount = round((float) $struct->amount, 2);
            if ($amount <= 0) {
                continue;
            }

            $row = ['name' => $struct->salaryComponent->name, 'amount' => $amount];
            if (in_array($code, $otherCodes, true)) {
                $other[$code] = $row;
            } elseif (!in_array($code, $skip, true)) {
                $structure[$code] = $row;
            }
        }

        return [$other, $structure];
    }

    protected function calculateLatePenalty(Employee $employee, string $monthYear, Collection $structures): float
    {
        $struct = $structures->first(fn($s) => strtoupper((string) ($s->salaryComponent->code ?? '')) === 'LATE_PENALTY');
        $perOccurrence = $struct
            ? (float) $struct->amount
            : (float) config('payroll.late_penalty_per_occurrence', 0);

        if ($perOccurrence <= 0) {
            return 0.0;
        }

        $lateCount = $this->countLateOccurrences($employee->id, $monthYear);

        return $lateCount > 0 ? round($perOccurrence * $lateCount, 2) : 0.0;
    }

    protected function countLateOccurrences(int $employeeId, string $monthYear): int
    {
        $date = Carbon::parse($monthYear);

        return (int) Attendance::where('employee_id', $employeeId)
            ->whereBetween('attendance_date', [$date->copy()->startOfMonth(), $date->copy()->endOfMonth()])
            ->whereNotNull('clock_in')
            ->where(function ($q) {
                $q->where('time_late', '!=', '00:00')
                    ->where('time_late', '!=', '0:00')
                    ->where('time_late', '!=', '')
                    ->whereNotNull('time_late');
            })
            ->count();
    }
}
