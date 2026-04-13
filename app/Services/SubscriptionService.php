<?php

namespace App\Services;

use App\Models\CompanySubscription;
use App\Models\SubscriptionPlan;
use Carbon\Carbon;

class SubscriptionService
{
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
