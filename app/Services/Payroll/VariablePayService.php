<?php

namespace App\Services\Payroll;

use App\Models\VariablePayment;

class VariablePayService
{
    /**
     * Get pending variable payments for a specific month
     */
    public function getPendingPayments($employee_id, $monthYear)
    {
        return VariablePayment::where('employee_id', $employee_id)
            ->where('month_year', $monthYear)
            ->where('is_processed', false)
            ->get();
    }

    /**
     * Mark payments as processed
     */
    public function markAsProcessed($paymentIds)
    {
        return VariablePayment::whereIn('id', $paymentIds)->update(['is_processed' => true]);
    }
}
