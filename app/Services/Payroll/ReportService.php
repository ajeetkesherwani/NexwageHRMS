<?php

namespace App\Services\Payroll;

use App\Models\PayrollBatchItem;
use Maatwebsite\Excel\Facades\Excel;
use App\Services\Payroll\Reports\BankTransferExport;

class ReportService
{
    /**
     * Generate Bank Transfer Sheet (Excel)
     */
    public function generateBankTransferSheet($batchId)
    {
        $items = PayrollBatchItem::with('employee.bankAccount')
            ->where('payroll_batch_id', $batchId)
            ->get();

        $data = $items->map(function($item) {
            return [
                'Employee Name' => $item->employee->full_name,
                'Account Number' => $item->employee->bankAccount->account_number ?? 'N/A',
                'IFSC Code' => $item->employee->bankAccount->bank_code ?? 'N/A', // or ifsc
                'Amount' => $item->net_salary,
                'Payment Mode' => 'NEFT/RTGS',
                'Remarks' => 'Salary for ' . $item->batch->month_year
            ];
        });

        return $data;
    }
}
