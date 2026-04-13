<?php

namespace App\Services\Payroll;

use App\Models\EmployeeLoan;
use Illuminate\Support\Facades\DB;

class LoanService
{
    /**
     * Deduct EMI for an employee and update balance
     */
    public function processDeduction($employee_id, $monthYear)
    {
        $loan = EmployeeLoan::where('employee_id', $employee_id)
            ->where('status', 'active')
            ->where('remaining_balance', '>', 0)
            ->first();

        if (!$loan) {
            return 0;
        }

        $emi = min($loan->emi_amount, $loan->remaining_balance);

        return DB::transaction(function() use ($loan, $emi) {
            $loan->remaining_balance -= $emi;
            if ($loan->remaining_balance <= 0) {
                $loan->status = 'completed';
            }
            $loan->save();

            return $emi;
        });
    }
}
