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
    ) {}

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
        ?array $employeeContext = null
    ): array {
        $warnings = [];
        $context = $employeeContext ?? [];
        $regime = $employee->tax_regime ?? 'new';
        $months = max(1, $remainingMonths);

        $pfBase = $this->earningBase($structures, 'is_pf_applicable', $basicSalary);
        if ($pfBase <= 0 && ! empty($context['basic_salary'])) {
            $pfBase = (float) $context['basic_salary'];
        }

        $esiBase = $this->earningBase($structures, 'is_esic_applicable', $grossEarnings);
        $ptBase = $this->earningBase($structures, 'is_pt_applicable', $grossEarnings);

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
        $pt = $this->statutoryService->calculatePT($ptBase, $ptState, (int) $employee->company_id);

        $monthlyTaxable = $this->taxableSalaryService->calculateTaxableSalary(
            $employee->id,
            $monthYear,
            $regime
        );
        $projectedCurrentEmployerSalary = round($monthlyTaxable * $months, 2);

        $taxBreakdown = $this->comprehensiveTaxService->calculateProjectionFromAnnual(
            $employee,
            $projectedCurrentEmployerSalary,
            $ytdTaxDeducted,
            $months
        );
        
        $tds = $taxBreakdown['monthly_tds'];
        $projectedAnnualTaxable = $taxBreakdown['taxable_income'];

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
        ];
    }

    protected function applyEmployerLopIfNeeded(array $employer, Employee $employee, ?array $attendance): array
    {
        if (! $attendance) {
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

    public function resolveEarningBase(Collection $structures, string $flag, float $fallback): float
    {
        return $this->earningBase($structures, $flag, $fallback);
    }

    protected function earningBase(Collection $structures, string $flag, float $fallback): float
    {
        $sum = $structures
            ->filter(fn ($s) => $s->salaryComponent
                && $s->salaryComponent->type === 'earning'
                && $s->salaryComponent->{$flag})
            ->sum(fn ($s) => (float) $s->amount);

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
            } elseif (! in_array($code, $skip, true)) {
                $structure[$code] = $row;
            }
        }

        return [$other, $structure];
    }

    protected function calculateLatePenalty(Employee $employee, string $monthYear, Collection $structures): float
    {
        $struct = $structures->first(fn ($s) => strtoupper((string) ($s->salaryComponent->code ?? '')) === 'LATE_PENALTY');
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
