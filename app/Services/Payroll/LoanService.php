<?php

namespace App\Services\Payroll;

use App\Models\EmployeeLoan;
use Illuminate\Support\Facades\DB;

class LoanService
{
    /**
     * Read EMI amount without updating loan balance (preview / dry-run).
     */
    public function getEmiDeductionAmount($employee_id): float
    {
        $loan = EmployeeLoan::where('employee_id', $employee_id)
            ->where('status', 'active')
            ->where('remaining_balance', '>', 0)
            ->first();

        if (! $loan) {
            return 0.0;
        }

        return (float) min($loan->emi_amount, $loan->remaining_balance);
    }

    /**
     * Deduct EMI for an employee and update balance
     */
    public function processDeduction($employee_id, $monthYear)
    {
        $emi = $this->getEmiDeductionAmount($employee_id);
        if ($emi <= 0) {
            return 0;
        }

        $loan = EmployeeLoan::where('employee_id', $employee_id)
            ->where('status', 'active')
            ->where('remaining_balance', '>', 0)
            ->first();

        return DB::transaction(function () use ($loan, $emi) {
            $loan->remaining_balance -= $emi;
            if ($loan->remaining_balance <= 0) {
                $loan->status = 'completed';
            }
            $loan->save();

            return $emi;
        });
    }
}
