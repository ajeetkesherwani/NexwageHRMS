<?php

namespace App\Services\Payroll;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\PayrollBatch;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Orchestrates payroll deductions: PF, ESI, PT, TDS, loan, late penalty, other.
 *
 * Total deduction = PF + PT + ESI + TDS + LOAN + PENALTY + OTHER
 * Net pay = Gross earnings - total deduction
 */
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
        protected LoanService $loanService
    ) {}

    /**
     * @param  Collection  $structures  Active employee_salary_structures with salaryComponent
     * @return array{
     *   pf: float,
     *   esi: float,
     *   pt: float,
     *   tds: float,
     *   loan: float,
     *   late_penalty: float,
     *   other: array<string, array{name: string, amount: float}>,
     *   other_total: float,
     *   structure_deductions: array<string, array{name: string, amount: float}>,
     *   structure_deductions_total: float,
     *   total: float,
     *   statutory: array<string, mixed>,
     *   deductions: array<string, mixed>,
     *   employer_statutory: array<string, mixed>,
     *   warnings: array<int, string>
     * }
     */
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
        $employeeContext = $employeeContext ?? [];

        $pfWageBase = $this->resolvePfWageBase($structures, $basicSalary);
        if ($pfWageBase <= 0 && ! empty($employeeContext['basic_salary'])) {
            $pfWageBase = (float) $employeeContext['basic_salary'];
        }
        $esiGrossBase = $this->resolveEsiGrossBase($structures, $grossEarnings);
        $ptGrossBase = $this->resolvePtGrossBase($structures, $grossEarnings);

        $pf = $this->statutoryService->calculatePF($pfWageBase, $employee);
        if ($employee->pf_enabled && empty(trim((string) $employee->uan_number))) {
            $warnings[] = __('UAN number is required when PF is enabled for employee :name.', ['name' => $employee->full_name]);
        }

        $esiEligible = $this->statutoryService->isEligibleForESI($employee, $esiGrossBase, $batch);
        $esi = 0.0;
        if ($employee->esi_enabled ?? true) {
            $esi = $this->statutoryService->calculateESI($esiGrossBase, $esiEligible);
            if ($esi > 0 && empty(trim((string) $employee->esic_number))) {
                $warnings[] = __('ESIC number is recommended when ESI deduction applies for :name.', ['name' => $employee->full_name]);
            }
        }

        $ptState = $this->statutoryService->normalizePtState(
            $employeeContext['professional_tax_state'] ?? $employee->professional_tax_state
        );
        $pt = $this->statutoryService->calculatePT($ptGrossBase, $ptState, (int) $employee->company_id);

        $projectedAnnualGross = $grossEarnings * max(1, $remainingMonths);
        $tds = $this->taxService->calculateTDS(
            $projectedAnnualGross,
            $ytdTaxDeducted,
            max(1, $remainingMonths),
            $employee->tax_regime ?? 'new'
        );

        $loan = $dryRun
            ? (float) $this->loanService->getEmiDeductionAmount($employee->id)
            : (float) $this->loanService->processDeduction($employee->id, $monthYear);
        $latePenalty = $this->calculateLatePenalty($employee, $monthYear, $structures, $grossEarnings);

        $other = $this->resolveOtherDeductions($structures);
        $otherTotal = round(array_sum(array_column($other, 'amount')), 2);

        $structureDeductions = $this->resolveStructureDeductions($structures);
        $structureTotal = round(array_sum(array_column($structureDeductions, 'amount')), 2);

        $statutory = [
            'PF' => [
                'name' => __('Provident Fund'),
                'amount' => $pf,
                'enabled' => (bool) ($employee->pf_enabled ?? true),
                'formula' => 'min(basic × 12%, ₹1800)',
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
                'hra_city_type' => $employeeContext['hra_residence_city_type'] ?? $employee->hra_residence_city_type,
            ],
            'TDS' => [
                'name' => __('Income Tax (TDS)'),
                'amount' => $tds,
                'regime' => $employee->tax_regime ?? 'new',
            ],
        ];

        $deductions = [];
        if ($loan > 0) {
            $deductions['LOAN'] = ['name' => __('Loan Recovery'), 'amount' => $loan];
        }
        if ($latePenalty > 0) {
            $deductions['LATE_PENALTY'] = ['name' => __('Late Penalty'), 'amount' => $latePenalty];
        }
        foreach ($other as $code => $row) {
            $deductions[$code] = $row;
        }
        foreach ($structureDeductions as $code => $row) {
            $deductions[$code] = $row;
        }

        $total = round($pf + $esi + $pt + $tds + $loan + $latePenalty + $otherTotal + $structureTotal, 2);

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

        $employerStatutory = $this->statutoryService->calculateEmployerContributions(
            $pfWageBase,
            $esiGrossBase,
            $employee,
            $batch,
            $esiEligible
        );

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
            'employer_statutory' => $employerStatutory,
            'warnings' => $warnings,
            'projected_annual_gross' => $projectedAnnualGross,
        ];
    }

    protected function resolvePfWageBase(Collection $structures, float $basicSalary): float
    {
        $fromComponents = $structures
            ->filter(fn ($s) => $s->salaryComponent
                && $s->salaryComponent->type === 'earning'
                && $s->salaryComponent->is_pf_applicable)
            ->sum(fn ($s) => (float) $s->amount);

        return $fromComponents > 0 ? round($fromComponents, 2) : $basicSalary;
    }

    protected function resolveEsiGrossBase(Collection $structures, float $grossEarnings): float
    {
        $fromComponents = $structures
            ->filter(fn ($s) => $s->salaryComponent
                && $s->salaryComponent->type === 'earning'
                && $s->salaryComponent->is_esic_applicable)
            ->sum(fn ($s) => (float) $s->amount);

        return $fromComponents > 0 ? round($fromComponents, 2) : $grossEarnings;
    }

    protected function resolvePtGrossBase(Collection $structures, float $grossEarnings): float
    {
        $fromComponents = $structures
            ->filter(fn ($s) => $s->salaryComponent
                && $s->salaryComponent->type === 'earning'
                && $s->salaryComponent->is_pt_applicable)
            ->sum(fn ($s) => (float) $s->amount);

        return $fromComponents > 0 ? round($fromComponents, 2) : $grossEarnings;
    }

    /**
     * Uniform / food / notice period recovery from salary structure by standard codes.
     */
    protected function resolveOtherDeductions(Collection $structures): array
    {
        $codes = array_map('strtoupper', self::OTHER_DEDUCTION_CODES);
        $other = [];

        foreach ($structures->where('salaryComponent.type', 'deduction') as $struct) {
            $code = strtoupper((string) $struct->salaryComponent->code);
            if (! in_array($code, $codes, true)) {
                continue;
            }
            $amount = round((float) $struct->amount, 2);
            if ($amount <= 0) {
                continue;
            }
            $other[$code] = [
                'name' => $struct->salaryComponent->name,
                'amount' => $amount,
            ];
        }

        return $other;
    }

    /**
     * Non-statutory, non-other deduction components (e.g. voluntary deductions).
     */
    protected function resolveStructureDeductions(Collection $structures): array
    {
        $skip = array_merge(
            array_map('strtoupper', self::OTHER_DEDUCTION_CODES),
            ['LATE_PENALTY', 'LOAN_EMI', 'LOAN']
        );

        $rows = [];
        foreach ($structures->where('salaryComponent.type', 'deduction') as $struct) {
            $code = strtoupper((string) $struct->salaryComponent->code);
            if (in_array($code, $skip, true)) {
                continue;
            }
            $amount = round((float) $struct->amount, 2);
            if ($amount <= 0) {
                continue;
            }
            $rows[$code] = [
                'name' => $struct->salaryComponent->name,
                'amount' => $amount,
            ];
        }

        return $rows;
    }

    protected function calculateLatePenalty(
        Employee $employee,
        string $monthYear,
        Collection $structures,
        float $grossEarnings
    ): float {
        $struct = $structures->first(fn ($s) => strtoupper((string) ($s->salaryComponent->code ?? '')) === 'LATE_PENALTY');
        $perOccurrence = $struct
            ? (float) $struct->amount
            : (float) config('payroll.late_penalty_per_occurrence', 0);

        if ($perOccurrence <= 0) {
            return 0.0;
        }

        $lateCount = $this->countLateOccurrences($employee->id, $monthYear);
        if ($lateCount <= 0) {
            return 0.0;
        }

        return round($perOccurrence * $lateCount, 2);
    }

    protected function countLateOccurrences(int $employeeId, string $monthYear): int
    {
        $date = Carbon::parse($monthYear);
        $start = $date->copy()->startOfMonth();
        $end = $date->copy()->endOfMonth();

        return (int) Attendance::where('employee_id', $employeeId)
            ->whereBetween('attendance_date', [$start, $end])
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
