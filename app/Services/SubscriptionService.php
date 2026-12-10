<?php

namespace App\Services;

use App\Models\CompanySubscription;
use App\Models\Company;
use App\Models\SubscriptionPlan;
use Carbon\Carbon;

class SubscriptionService
{
    public const AVAILABLE_MODULES = [
        'users' => 'Users & Roles',
        'employees' => 'Employees',
        'customize_setting' => 'Customize Setting',
        'organization' => 'Organization',
        'core_hr' => 'Core HR & Reimbursements',
        'attendance' => 'Attendance & Timesheets',
        'leave' => 'Leave & Holidays',
        'payroll' => 'Payroll & Payslips',
        'onboarding' => 'Onboarding & Form 16',
        'performance' => 'Performance',
        'documents_assets' => 'Documents & Assets',
        'compliance' => 'Compliance & Security',
        'calendar' => 'HR Calendar',
        'reports' => 'HR Reports',
        'project' => 'Projects',
        'task' => 'Tasks',
        'tickets' => 'Support Tickets',
    ];

    public static function activeSubscription(?int $companyId): ?CompanySubscription
    {
        if (!$companyId) {
            return null;
        }

        $sub = CompanySubscription::with('plan')
            ->where('company_id', $companyId)
            ->where('status', 'active')
            ->latest('id')
            ->first();

        if (!$sub) {
            $branch = Company::find($companyId);
            if ($branch && $branch->user_id) {
                $owner = \App\Models\User::find($branch->user_id);
                if ($owner && $owner->company_id && (int) $owner->company_id !== (int) $companyId) {
                    $sub = CompanySubscription::with('plan')
                        ->where('company_id', $owner->company_id)
                        ->where('status', 'active')
                        ->latest('id')
                        ->first();
                }
            }
        }

        return $sub;
    }

    public static function effectiveEmployeeLimit(?int $companyId): ?int
    {
        $sub = self::activeSubscription($companyId);
        if (!$sub) {
            return null;
        }

        if ($sub->custom_employee_limit !== null) {
            return (int) $sub->custom_employee_limit;
        }

        return $sub->plan?->employee_limit !== null ? (int) $sub->plan->employee_limit : null;
    }

    public static function effectiveModules(?int $companyId): ?array
    {
        $sub = self::activeSubscription($companyId);
        if (!$sub) {
            return null;
        }

        if (is_array($sub->custom_modules) && count($sub->custom_modules) > 0) {
            return $sub->custom_modules;
        }

        if (is_array($sub->plan?->modules) && count($sub->plan->modules) > 0) {
            return $sub->plan->modules;
        }

        return null;
    }

    public static function hasModule(?int $companyId, string $module): bool
    {
        if (!$companyId) {
            return true;
        }

        $modules = self::effectiveModules($companyId);
        if ($modules === null) {
            return true;
        }

        return in_array($module, $modules, true);
    }
    /**
     * Check if company has an active plan
     */
    public function checkActiveSubscription($companyId)
    {
        return CompanySubscription::where('company_id', $companyId)
            ->where('status', 'active')
            ->where('ends_at', '>=', now())
            ->exists();
    }

    /**
     * Upgrade/Renew Subscription
     */
    public function subscribe($companyId, $planId, $months = 1)
    {
        $plan = SubscriptionPlan::findOrFail($planId);
        
        return CompanySubscription::updateOrCreate(
            ['company_id' => $companyId],
            [
                'plan_id' => $planId,
                'starts_at' => now(),
                'ends_at' => now()->addMonths($months),
                'status' => 'active'
            ]
        );
    }
}
