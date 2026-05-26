<?php

namespace App\Services\Payroll;

use App\Models\Employee;
use App\Models\ProfessionalTaxSlab;

class StatutoryService
{
    public const PF_EMPLOYEE_RATE = 0.12;

    public const PF_MONTHLY_CAP = 1800;

    public const ESI_GROSS_THRESHOLD = 21000;

    /**
     * Employee PF: min(basic × 12%, ₹1800) when PF enabled and UAN present.
     */
    public function calculatePF(float $basic, ?Employee $employee = null): float
    {
        if ($employee && ! ($employee->pf_enabled ?? true)) {
            return 0.0;
        }

        if ($employee && empty(trim((string) $employee->uan_number))) {
            return 0.0;
        }

        $raw = round($basic * self::PF_EMPLOYEE_RATE, 2);

        return round(min($raw, self::PF_MONTHLY_CAP), 2);
    }

    public function isEligibleForESI(Employee $employee, float $gross, $batch = null): bool
    {
        if (! ($employee->esi_enabled ?? true)) {
            return false;
        }

        if ($gross <= self::ESI_GROSS_THRESHOLD) {
            return true;
        }

        if ($batch && $batch->esi_contribution_period_start) {
            $periodStart = \Carbon\Carbon::parse($batch->esi_contribution_period_start);

            $wasEligibleAtStart = \App\Models\PayrollBatchItem::where('employee_id', $employee->id)
                ->whereHas('batch', function ($q) use ($periodStart) {
                    $q->where('processing_date', $periodStart->format('Y-m-d'));
                })
                ->where('gross_earnings', '<=', self::ESI_GROSS_THRESHOLD)
                ->exists();

            if ($wasEligibleAtStart) {
                return true;
            }
        }

        return false;
    }

    /**
     * Employee ESI: 0.75% of gross when eligible.
     */
    public function calculateESI(float $gross, bool $isEligible = true): float
    {
        if (! $isEligible || $gross <= 0) {
            return 0.0;
        }

        return (float) ceil($gross * 0.0075);
    }

    public function normalizePtState(?string $state): string
    {
        $state = trim((string) $state);
        if ($state === '') {
            return 'default';
        }

        return $state;
    }

    /**
     * Professional tax from company state-wise slabs (monthly gross band).
     */
    public function calculatePT(float $gross, string $state, int $companyId): float
    {
        $state = $this->normalizePtState($state);

        $slab = ProfessionalTaxSlab::where('company_id', $companyId)
            ->where('state', $state)
            ->where('salary_from', '<=', $gross)
            ->where(function ($q) use ($gross) {
                $q->where('salary_to', '>=', $gross)->orWhereNull('salary_to');
            })
            ->orderByDesc('salary_from')
            ->first();

        if ($slab) {
            return round((float) $slab->tax_amount, 2);
        }

        return round((float) $this->defaultPtForState($state, $gross), 2);
    }

    /**
     * Fallback PT when company slabs are not configured (common India monthly rules).
     */
    protected function defaultPtForState(string $state, float $gross): float
    {
        $rules = config('payroll.default_pt_by_state', []);

        if (! isset($rules[$state])) {
            return 0.0;
        }

        foreach ($rules[$state] as $band) {
            $from = (float) ($band['from'] ?? 0);
            $to = $band['to'] ?? null;
            if ($gross >= $from && ($to === null || $gross <= $to)) {
                return (float) ($band['amount'] ?? 0);
            }
        }

        return 0.0;
    }

    public function calculateEmployerContributions(
        float $basic,
        float $gross,
        ?Employee $employee = null,
        $batch = null,
        ?bool $esiEligible = null
    ): array {
        $pfEnabled = $employee ? ($employee->pf_enabled ?? true) : true;
        $hasUan = $employee ? ! empty(trim((string) $employee->uan_number)) : true;

        if (! $pfEnabled || ! $hasUan) {
            return [
                'pf_employer' => 0.0,
                'eps_employer' => 0.0,
                'epf_employer' => 0.0,
                'esi_employer' => 0.0,
            ];
        }

        $pfWageLimit = 15000;
        $eligibleBasic = min($basic, $pfWageLimit);

        $epsEmployer = round($eligibleBasic * 0.0833, 2);
        $epfEmployer = round(($eligibleBasic * 0.12) - $epsEmployer, 2);

        if ($esiEligible === null && $employee) {
            $esiEligible = $this->isEligibleForESI($employee, $gross, $batch);
        }

        $esiEmployer = ($esiEligible && ($employee?->esi_enabled ?? true))
            ? (float) ceil($gross * 0.0325)
            : 0.0;

        return [
            'pf_employer' => round($eligibleBasic * 0.12, 2),
            'eps_employer' => $epsEmployer,
            'epf_employer' => $epfEmployer,
            'esi_employer' => $esiEmployer,
        ];
    }
}
