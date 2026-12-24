<?php

namespace App\Services\Payslip;

use Carbon\Carbon;
use InvalidArgumentException;

class UpPayslipCalculator
{
    public function roundByRule(float $value, string $ruleKey): float
    {
        $mode = config("up_payslip.rounding.{$ruleKey}", 'nearest');

        return match ($mode) {
            'ceil' => (float) ceil($value),
            'floor' => (float) floor($value),
            'exact' => round($value, 2),
            default => round($value, 0),
        };
    }

    public function resolvePfCeiling(string $dateString): float
    {
        $date = Carbon::parse($dateString)->startOfDay();
        $ceilings = config('up_payslip.pf.ceilings', []);
        usort($ceilings, fn ($a, $b) => strcmp($b['effective_from'], $a['effective_from']));

        foreach ($ceilings as $row) {
            if ($date->greaterThanOrEqualTo(Carbon::parse($row['effective_from'])->startOfDay())) {
                return (float) $row['limit'];
            }
        }

        return 15000.0;
    }

    public function resolveContributionPeriodKey(string $wagePeriod): string
    {
        [$year, $month] = array_map('intval', explode('-', $wagePeriod));
        if ($month >= 4 && $month <= 9) {
            return "{$year}-H1";
        }
        $h2Year = $month >= 10 ? $year : ($year - 1);
        return "{$h2Year}-H2";
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function calculate(array $input): array
    {
        $earnings = [
            'basic' => (float) ($input['basic'] ?? 0),
            'da' => (float) ($input['da'] ?? 0),
            'hra' => (float) ($input['hra'] ?? 0),
            'conveyance' => (float) ($input['conveyance'] ?? 0),
            'special_allowance' => (float) ($input['special_allowance'] ?? 0),
            'overtime_amount' => (float) ($input['overtime_amount'] ?? 0),
            'bonus' => (float) ($input['bonus'] ?? 0),
            'arrears' => (float) ($input['arrears'] ?? 0),
            'reimbursements' => (float) ($input['reimbursements'] ?? 0),
        ];

        $grossEarnings = round(array_sum($earnings), 2);

        // Code on Wages: 50% Exclusion Cap Rule
        $includedKeys = config('up_payslip.wages.included_components', ['basic', 'da', 'special_allowance']);
        $excludedKeys = config('up_payslip.wages.excluded_components', ['hra', 'conveyance', 'overtime_amount', 'bonus', 'arrears', 'reimbursements']);
        $capRatio = (float) config('up_payslip.wages.exclusion_cap_ratio', 0.50);

        $includedSum = 0.0;
        foreach ($includedKeys as $key) {
            $includedSum += $earnings[$key] ?? 0.0;
        }

        $excludedSum = 0.0;
        foreach ($excludedKeys as $key) {
            $excludedSum += $earnings[$key] ?? 0.0;
        }

        $maxAllowedExcluded = $grossEarnings * $capRatio;
        $excessExcluded = max(0.0, $excludedSum - $maxAllowedExcluded);
        $codeWages = $this->roundByRule($includedSum + $excessExcluded, 'wages');

        // PF Calculation
        $payDate = (string) ($input['pay_date'] ?? ($input['wage_period'] ?? now()->format('Y-m')) . '-28');
        $pfCeiling = $this->resolvePfCeiling($payDate);
        $allowActualWages = (bool) config('up_payslip.pf.allow_actual_wages', true)
            && (bool) ($input['pf_on_actual_wages'] ?? false);
        $isEpsEligible = (bool) ($input['is_eps_eligible'] ?? true);

        $pfWages = $allowActualWages ? $codeWages : min($codeWages, $pfCeiling);
        $pfEmployee = $this->roundByRule($pfWages * (float) config('up_payslip.pf.employee_rate', 0.12), 'pf_employee');
        $pfEmployerTotal = $this->roundByRule($pfWages * (float) config('up_payslip.pf.employer_total_rate', 0.12), 'pf_employer_total');

        $epsWages = min($pfWages, $pfCeiling);
        $pfEmployerEps = $isEpsEligible
            ? $this->roundByRule($epsWages * (float) config('up_payslip.pf.eps_rate', 0.0833), 'eps')
            : 0.0;
        $pfEmployerEpf = max(0.0, round($pfEmployerTotal - $pfEmployerEps, 2));
        $pfEmployerEdli = $this->roundByRule(min($codeWages, $pfCeiling) * (float) config('up_payslip.pf.edli_rate', 0.005), 'edli');

        // ESI Calculation
        $wagePeriod = (string) ($input['wage_period'] ?? Carbon::parse($payDate)->format('Y-m'));
        $currentPeriodKey = $this->resolveContributionPeriodKey($wagePeriod);
        $isDisabled = (bool) ($input['is_disabled'] ?? false);
        $esiLimit = (float) ($isDisabled
            ? config('up_payslip.esi.disability_wage_limit', 25000)
            : config('up_payslip.esi.wage_limit', 21000));

        $coveredInPeriod = !empty($input['esi_covered_period']) && $input['esi_covered_period'] === $currentPeriodKey;
        $esiApplicable = ($codeWages > 0 && $codeWages <= $esiLimit) || $coveredInPeriod;

        $esiEmployee = 0.0;
        $esiEmployer = 0.0;
        $paidDays = (float) ($input['paid_days'] ?? ($input['days_in_month'] ?? 30));
        if ($esiApplicable) {
            $avgDailyWage = $paidDays > 0 ? ($grossEarnings / $paidDays) : 0.0;
            $dailyExemption = (float) config('up_payslip.esi.daily_wage_exemption_limit', 176);

            $esiEmployee = $avgDailyWage <= $dailyExemption
                ? 0.0
                : $this->roundByRule($codeWages * (float) config('up_payslip.esi.employee_rate', 0.0075), 'esi_employee');
            $esiEmployer = $this->roundByRule($codeWages * (float) config('up_payslip.esi.employer_rate', 0.0325), 'esi_employer');
        }

        // Professional Tax (0 for UP, configurable for other states)
        $state = strtoupper((string) ($input['state'] ?? config('up_payslip.default_state', 'UP')));
        $professionalTax = (float) config("up_payslip.professional_tax.{$state}", 0);

        // Manual deductions
        $vpf = (float) ($input['vpf'] ?? 0);
        $tds = (float) ($input['tds'] ?? 0);
        $lwf = (float) ($input['labour_welfare_fund'] ?? 0);
        $loanAdvance = (float) ($input['loan_advance'] ?? 0);
        $otherDeductions = (float) ($input['other_deductions'] ?? 0);

        $totalDeductions = round(
            $pfEmployee + $vpf + $esiEmployee + $tds + $professionalTax + $lwf + $loanAdvance + $otherDeductions,
            2
        );
        $netPay = $this->roundByRule($grossEarnings - $totalDeductions, 'net_pay');

        if ($netPay < 0) {
            throw new InvalidArgumentException('Net pay cannot be negative.');
        }

        return [
            'code_wages' => $codeWages,
            'pf_ceiling' => $pfCeiling,
            'pf_wages' => $pfWages,
            'excess_excluded_wages' => round($excessExcluded, 2),
            'pf_employee' => $pfEmployee,
            'vpf' => $vpf,
            'esi_applicable' => $esiApplicable,
            'esi_period_key' => $esiApplicable ? $currentPeriodKey : ($input['esi_covered_period'] ?? null),
            'esi_employee' => $esiEmployee,
            'tds' => $tds,
            'professional_tax' => $professionalTax,
            'labour_welfare_fund' => $lwf,
            'loan_advance' => $loanAdvance,
            'other_deductions' => $otherDeductions,
            'pf_employer_epf' => $pfEmployerEpf,
            'pf_employer_eps' => $pfEmployerEps,
            'pf_employer_edli' => $pfEmployerEdli,
            'esi_employer' => $esiEmployer,
            'gross_earnings' => $grossEarnings,
            'total_deductions' => $totalDeductions,
            'net_pay' => $netPay,
            'net_pay_words' => IndianNumberToWords::convert($netPay),
        ];
    }
}
