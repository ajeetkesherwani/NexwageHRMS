<?php

namespace App\Services\Payroll;

use App\Models\Employee;

class StatutoryService
{
    /**
     * Calculate Employee PF Contribution (Standard 12% of Basic)
     */
    public function calculatePF($basic, $isVoluntary = false, $voluntaryAmount = 0)
    {
        if ($isVoluntary) {
            return $voluntaryAmount;
        }

        $pf_wage_limit = 15000;
        $eligible_basic = min($basic, $pf_wage_limit);
        
        return round($eligible_basic * 0.12, 2);
    }

    /**
     * Determine ESI eligibility based on contribution period
     */
    public function isEligibleForESI($employee, $gross, $batch)
    {
        // 1. Threshold check
        if ($gross <= 21000) {
            return true;
        }

        // 2. Contribution Period Persistence Logic
        // Periods: Apr-Sep and Oct-Mar
        if ($batch && $batch->esi_contribution_period_start) {
            $periodStart = \Carbon\Carbon::parse($batch->esi_contribution_period_start);
            
            // Check if employee was eligible at the start of THIS contribution period
            // In a real system, we'd check the first batch of this period or the joining date eligibility
            $wasEligibleAtStart = \App\Models\PayrollBatchItem::where('employee_id', $employee->id)
                ->whereHas('batch', function($q) use ($periodStart) {
                    $q->where('processing_date', $periodStart->format('Y-m-d'));
                })
                ->where('gross_earnings', '<=', 21000)
                ->exists();

            if ($wasEligibleAtStart) {
                return true;
            }
        }

        return false;
    }

    /**
     * Calculate Employee ESI Contribution (0.75% of Gross)
     */
    public function calculateESI($gross, $isEligible = true)
    {
        if (!$isEligible) {
            return 0;
        }

        return ceil($gross * 0.0075); 
    }

    /**
     * Calculate Professional Tax (Dynamic Slabs)
     */
    public function calculatePT($gross, $state, $companyId)
    {
        $slab = \App\Models\ProfessionalTaxSlab::where('company_id', $companyId)
            ->where('state', $state)
            ->where('salary_from', '<=', $gross)
            ->where(function($q) use ($gross) {
                $q->where('salary_to', '>=', $gross)->orWhereNull('salary_to');
            })
            ->first();

        return $slab ? $slab->tax_amount : 0;
    }

    /**
     * Calculate Employer Contributions (Statutory Split)
     */
    public function calculateEmployerContributions($basic, $gross)
    {
        $pf_wage_limit = 15000;
        $eligible_basic = min($basic, $pf_wage_limit);

        // EPS (Pension) is capped at wage limit
        $eps_employer = round($eligible_basic * 0.0833, 2);
        // Employer EPF is the remainder of the 12% contribution
        $epf_employer = round(($eligible_basic * 0.12) - $eps_employer, 2);

        return [
            'pf_employer' => round($eligible_basic * 0.12, 2),
            'eps_employer' => $eps_employer,
            'epf_employer' => $epf_employer,
            'esi_employer' => ($gross <= 21000) ? ceil($gross * 0.0325) : 0,
        ];
    }
}
