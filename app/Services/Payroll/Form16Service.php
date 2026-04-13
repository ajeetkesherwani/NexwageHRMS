<?php

namespace App\Services\Payroll;

use App\Models\PayrollBatchItem;
use App\Models\Form16Record;
use Barryvdh\DomPDF\Facade\Pdf as PDF;
use Illuminate\Support\Facades\Storage;

class Form16Service
{
    /**
     * Generate Form 16 Part B Summary for an employee
     */
    public function generateForm16($employee_id, $financial_year_id)
    {
        // 1. Aggregate all payroll items for the FY
        $items = PayrollBatchItem::where('employee_id', $employee_id)
            ->whereHas('batch', function($q) use ($financial_year_id) {
                $q->where('financial_year_id', $financial_year_id)->where('status', 'locked');
            })
            ->get();

        $totalEarnings = $items->sum('gross_earnings');
        $totalTDS = $items->sum(function($item) {
            return $item->statutory_breakdown['TDS']['amount'] ?? 0;
        });

        // 2. Mock PDF generation logic
        $data = [
            'employee' => \App\Models\Employee::find($employee_id),
            'fy' => \App\Models\FinancialYear::find($financial_year_id),
            'totalEarnings' => $totalEarnings,
            'totalTDS' => $totalTDS,
            'items' => $items
        ];

        $pdf = PDF::loadView('payroll.pdf.form16', $data);
        $fileName = "Form16_{$employee_id}_{$financial_year_id}.pdf";
        $filePath = "payroll/form16/{$fileName}";

        Storage::put($filePath, $pdf->output());

        return Form16Record::updateOrCreate(
            ['employee_id' => $employee_id, 'financial_year_id' => $financial_year_id],
            [
                'company_id' => $data['employee']->company_id,
                'file_path' => $filePath,
                'total_taxable_income' => $totalEarnings,
                'total_tax_deducted' => $totalTDS
            ]
        );
    }
}
