<?php

namespace App\Services\Payroll;

use App\Models\PayrollBatchItem;
use Barryvdh\DomPDF\Facade\Pdf as PDF;
use Illuminate\Support\Facades\Storage;

class PayslipService
{
    /**
     * Generate Payslip PDF for a batch item
     */
    public function generatePayslip($batchItemId)
    {
        $item = PayrollBatchItem::with('employee.company')->findOrFail($batchItemId);
        
        $data = [
            'item' => $item,
            'employee' => $item->employee,
            'company' => $item->employee->company,
            'earnings' => $item->earnings_breakdown,
            'deductions' => $item->deductions_breakdown,
            'statutory' => $item->statutory_breakdown,
        ];

        $pdf = PDF::loadView('payroll.pdf.payslip', $data);
        $fileName = "Payslip_{$item->employee->staff_id}_{$item->batch->month_year}.pdf";
        $filePath = "payroll/payslips/{$fileName}";

        Storage::put($filePath, $pdf->output());

        $item->update(['payslip_path' => $filePath]);

        return $filePath;
    }
}
