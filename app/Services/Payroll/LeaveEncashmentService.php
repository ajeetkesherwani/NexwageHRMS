<?php

namespace App\Services\Payroll;

class LeaveEncashmentService
{
    /**
     * Calculate Leave Encashment
     * Formula: (Basic / 30) * encashable_balance
     */
    public function calculateEncashment($basic, $encashableBalance)
    {
        if ($encashableBalance <= 0) {
            return 0;
        }

        $perDaySalary = $basic / 30; // Standard 30 days month for encashment
        
        return round($perDaySalary * $encashableBalance, 2);
    }
}
