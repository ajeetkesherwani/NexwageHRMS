<?php

namespace App\Http\Controllers;

use App\Models\PayrollBatchItem;
use App\Models\Payslip;
use Barryvdh\DomPDF\Facade\Pdf as PDF;

class EmployeePayslipController extends Controller
{
    public function myPayslips()
    {
        $employeeId = (int) auth()->id();

        $batchSlips = PayrollBatchItem::with('batch')
            ->where('employee_id', $employeeId)
            ->whereHas('batch', function ($q) {
                $q->whereIn('status', ['locked', 'completed']);
            })
            ->latest()
            ->get();

        $legacySlips = Payslip::where('employee_id', $employeeId)
            ->latest()
            ->get();

        return view('payroll.employee_payslips', compact('batchSlips', 'legacySlips'));
    }

    public function myPayslipPdf($id)
    {
        $employeeId = (int) auth()->id();
        $item = PayrollBatchItem::with(['batch', 'employee.company', 'employee.department', 'employee.designation'])
            ->where('id', $id)
            ->where('employee_id', $employeeId)
            ->firstOrFail();

        $monthYear = $item->batch?->month_year ?? now()->format('M-Y');
        $emp = $item->employee;
        $companyName = e($emp?->company?->company_name ?? config('app.name'));
        $empName = e(trim(($emp?->first_name ?? '') . ' ' . ($emp?->last_name ?? '')));
        $staffId = e((string) ($emp?->staff_id ?? $employeeId));
        $designation = e((string) ($emp?->designation?->designation_name ?? '-'));
        $department = e((string) ($emp?->department?->department_name ?? '-'));

        $earningsRows = '';
        foreach ((array) ($item->earnings_breakdown ?? []) as $label => $amt) {
            $val = is_array($amt) ? ($amt['calculated_amount'] ?? $amt['amount'] ?? $amt['fixed_amount'] ?? 0) : $amt;
            $name = is_array($amt) ? ($amt['name'] ?? $label) : $label;
            $earningsRows .= '<tr><td>' . e((string) $name) . '</td><td style="text-align:right;">' . number_format((float) $val, 2) . '</td></tr>';
        }

        $deductionRows = '';
        foreach ((array) ($item->statutory_breakdown ?? []) as $label => $amt) {
            if ($label === 'DEDUCTION_SUMMARY') {
                continue;
            }
            $val = is_array($amt) ? ($amt['amount'] ?? $amt['calculated_amount'] ?? 0) : $amt;
            if ((float) $val <= 0) {
                continue;
            }
            $name = is_array($amt) ? ($amt['name'] ?? $label) : $label;
            $deductionRows .= '<tr><td>' . e((string) $name) . '</td><td style="text-align:right;">' . number_format((float) $val, 2) . '</td></tr>';
        }
        foreach ((array) ($item->deductions_breakdown ?? []) as $label => $amt) {
            $val = is_array($amt) ? ($amt['amount'] ?? $amt['calculated_amount'] ?? 0) : $amt;
            if ((float) $val <= 0) {
                continue;
            }
            $name = is_array($amt) ? ($amt['name'] ?? $label) : $label;
            $deductionRows .= '<tr><td>' . e((string) $name) . '</td><td style="text-align:right;">' . number_format((float) $val, 2) . '</td></tr>';
        }

        $html = '<!DOCTYPE html><html><head><meta charset="utf-8"><style>
            body{font-family:DejaVu Sans,sans-serif;font-size:12px;color:#222;}
            h2{margin:0 0 4px;} .muted{color:#666;font-size:11px;}
            table{width:100%;border-collapse:collapse;margin-top:12px;}
            th,td{border:1px solid #ddd;padding:6px 8px;} th{background:#f5f5f5;text-align:left;}
            .summary{margin-top:14px;font-size:13px;font-weight:bold;}
        </style></head><body>
            <h2>' . $companyName . '</h2>
            <div class="muted">Payslip for ' . e((string) $monthYear) . '</div>
            <table>
                <tr><td><strong>Employee:</strong> ' . $empName . ' (' . $staffId . ')</td><td><strong>Department:</strong> ' . $department . '</td></tr>
                <tr><td><strong>Designation:</strong> ' . $designation . '</td><td><strong>Processing Date:</strong> ' . e((string) ($item->batch?->processing_date ?? '-')) . '</td></tr>
            </table>
            <table>
                <thead><tr><th>Earnings</th><th style="text-align:right;">Amount</th></tr></thead>
                <tbody>' . ($earningsRows ?: '<tr><td>Gross Earnings</td><td style="text-align:right;">' . number_format((float) $item->gross_earnings, 2) . '</td></tr>') . '</tbody>
            </table>
            <table>
                <thead><tr><th>Deductions</th><th style="text-align:right;">Amount</th></tr></thead>
                <tbody>' . ($deductionRows ?: '<tr><td>Total Deductions</td><td style="text-align:right;">' . number_format((float) $item->total_deductions, 2) . '</td></tr>') . '</tbody>
            </table>
            <div class="summary">
                Gross Earnings: ' . number_format((float) $item->gross_earnings, 2) . ' |
                Total Deductions: ' . number_format((float) $item->total_deductions, 2) . ' |
                Net Salary: ' . number_format((float) $item->net_salary, 2) . '
            </div>
        </body></html>';

        $pdf = PDF::loadHTML($html);
        $safeName = preg_replace('/[^A-Za-z0-9_-]/', '_', (string) $monthYear);
        return $pdf->download("payslip_{$safeName}.pdf");
    }

    //
	public function index($employee)
	{
		$logged_user = auth()->user();

		if ($logged_user->can('view-details-employee')||$logged_user->id==$employee)
		{
			if (request()->ajax())
			{
				return datatables()->of(Payslip::where('employee_id',$employee)->get())
					->setRowId(function ($payslip)
					{
						return $payslip->id;
					})
					->addColumn('action', function ($data) use ($employee,$logged_user)
					{
						if ($logged_user->can('modify-details-employee')||$logged_user->id==$employee)
						{
							// $button  = '<button type="button" name="show" id="' . $employee . '" class="show_payslip btn btn-success btn-sm"><i class="dripicons-preview"></i></button>';
							$button  = '<a id="' . $data->payslip_key . '" class="show btn btn-primary btn-sm" href="' . route('payslip_details.show', $data->payslip_key) . '"><i class="dripicons-preview"></i></a>';
							$button .= '&nbsp;&nbsp;';
							$button .= '<a id="' . $data->payslip_key . '" class="download btn btn-info btn-sm" href="' . route('payslip.pdf', $data->payslip_key) . '"><i class="dripicons-download"></i></a>';
							return $button;
						} else
						{
							return '';
						}
					})
					->rawColumns(['action'])
					->make(true);
			}
		}
		return abort('403', __('You are not authorized'));
	}
}
