<?php

namespace App\Http\Controllers\API\Employee;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\EmployeeAutomatedPayrollData;
use App\Models\PayrollBatchItem;
use App\Models\Payslip;
use App\Services\Payroll\PayrollMonthYearHelper;
use App\Services\Payroll\PayrollService;
use Barryvdh\DomPDF\Facade\Pdf as PDF;
use Carbon\Carbon;
use Illuminate\Http\Request;

class PayrollController extends Controller
{
    public function __construct(
        protected PayrollService $payrollService
    ) {
    }

    /**
     * Salary & deduction preview for logged-in employee (from emp_id only).
     */
    public function salaryPreview(Request $request)
    {
        $employeeId = ($request->user()->emp_id ?: $request->user()->id);
        if (!$employeeId) {
            return response()->json(['success' => false, 'message' => __('Employee profile not linked.')], 422);
        }

        $monthYear = $request->query('month_year') ?: PayrollMonthYearHelper::formatFromDate(now());
        if ($request->query('month_year') && !PayrollMonthYearHelper::isValid($monthYear)) {
            return response()->json(['success' => false, 'message' => __('Invalid month_year.')], 422);
        }

        $preview = $this->payrollService->previewByEmployeeId((int) $employeeId, $monthYear);

        return response()->json([
            'success' => true,
            'data' => [
                'month_year' => $monthYear,
                'context' => $preview['context'],
                'gross_earnings' => $preview['gross_earnings'],
                'basic_salary' => $preview['basic_salary'],
                'total_deductions' => $preview['total_deductions'],
                'net_salary' => $preview['net_salary'],
                'earnings' => $preview['earnings'],
                'deductions' => $preview['deductions_breakdown'],
                'statutory' => $preview['statutory_breakdown'],
            ],
        ]);
    }

    /**
     * Get list of payslips for authenticated employee (with current month salary & previous months PDF links)
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $employeeId = (int) ($user->emp_id ?: $user->id);
        $currentMonthLabel = PayrollMonthYearHelper::formatFromDate(now());

        $batchSlips = PayrollBatchItem::with('batch')
            ->where('employee_id', $employeeId)
            ->whereHas('batch', function ($q) {
                $q->whereIn('status', ['locked', 'completed']);
            })
            ->latest()
            ->get()
            ->map(function ($item) {
                return [
                    'id' => $item->id,
                    'source' => 'batch',
                    'month_year' => $item->batch->month_year,
                    'basic_salary' => (float) ($item->basic_salary ?? 0),
                    'gross_earnings' => (float) $item->gross_earnings,
                    'total_deductions' => (float) $item->total_deductions,
                    'net_salary' => (float) $item->net_salary,
                    'processing_date' => $item->batch->processing_date,
                    'pdf_url' => url("/api/v1/employee/payroll/payslips/{$item->id}/download"),
                ];
            });

        $legacySlips = Payslip::where('employee_id', $employeeId)
            ->latest()
            ->get()
            ->map(function ($slip) {
                return [
                    'id' => $slip->id,
                    'source' => 'payslip',
                    'month_year' => $slip->month_year,
                    'basic_salary' => (float) $slip->basic_salary,
                    'gross_earnings' => (float) $slip->basic_salary,
                    'total_deductions' => 0.0,
                    'net_salary' => (float) $slip->net_salary,
                    'processing_date' => optional($slip->created_at)->toDateString(),
                    'pdf_url' => url("/api/v1/employee/payroll/payslips/{$slip->id}/download?source=payslip"),
                ];
            });

        $allSlips = $batchSlips->concat($legacySlips)->values();
        $currentSlip = $allSlips->first(fn ($s) => strcasecmp((string) $s['month_year'], $currentMonthLabel) === 0);

        if (!$currentSlip) {
            try {
                $preview = $this->payrollService->previewByEmployeeId($employeeId, $currentMonthLabel);
                $currentSlip = [
                    'id' => null,
                    'source' => 'preview',
                    'month_year' => $currentMonthLabel,
                    'basic_salary' => (float) ($preview['basic_salary'] ?? 0),
                    'gross_earnings' => (float) ($preview['gross_earnings'] ?? 0),
                    'total_deductions' => (float) ($preview['total_deductions'] ?? 0),
                    'net_salary' => (float) ($preview['net_salary'] ?? 0),
                    'processing_date' => null,
                    'pdf_url' => null,
                ];
            } catch (\Throwable $e) {
                $currentSlip = [
                    'id' => null,
                    'source' => 'preview',
                    'month_year' => $currentMonthLabel,
                    'basic_salary' => 0.0,
                    'gross_earnings' => 0.0,
                    'total_deductions' => 0.0,
                    'net_salary' => 0.0,
                    'processing_date' => null,
                    'pdf_url' => null,
                ];
            }
        }

        $previousSlips = $allSlips->filter(fn ($s) => strcasecmp((string) $s['month_year'], $currentMonthLabel) !== 0)->values();

        return response()->json([
            'success' => true,
            'data' => $previousSlips,
            'current_month' => $currentSlip,
            'previous_months' => $previousSlips,
        ]);
    }

    /**
     * Get details of a specific payslip
     */
    public function show(Request $request, $id)
    {
        $employeeId = ($request->user()->emp_id ?: $request->user()->id);

        $item = PayrollBatchItem::with('batch', 'employee.designation', 'employee.company')
            ->where('id', $id)
            ->where('employee_id', $employeeId)
            ->firstOrFail();

        return response()->json([
            'success' => true,
            'data' => [
                'item' => $item,
                'earnings' => $item->earnings_breakdown,
                'deductions' => $item->deductions_breakdown,
                'statutory' => $item->statutory_breakdown,
            ]
        ]);
    }

    /**
     * Download Payslip PDF directly for authenticated employee
     */
    public function download(Request $request, $id)
    {
        $employeeId = (int) ($request->user()->emp_id ?: $request->user()->id);
        $source = strtolower((string) $request->query('source', 'batch'));

        if ($source === 'payslip') {
            $payslip = Payslip::where('id', $id)->where('employee_id', $employeeId)->firstOrFail();
            $monthYear = $payslip->month_year;
            $firstDate = date('Y-m-d', strtotime('first day of ' . $monthYear));
            $lastDate = date('Y-m-d', strtotime('last day of ' . $monthYear));

            $employee = Employee::with([
                'user:id,username',
                'company.Location.country',
                'department:id,department_name',
                'designation:id,designation_name',
                'employeeAttendance' => fn ($q) => $q->whereBetween('attendance_date', [$firstDate, $lastDate]),
            ])->where('id', $payslip->employee_id)->firstOrFail()->toArray();

            $employee['hours_amount'] = 0;
            $employee['pension_amount'] = $payslip->pension_amount;

            PDF::setOptions(['dpi' => 150, 'defaultFont' => 'sans-serif', 'tempDir' => storage_path('temp')]);
            $pdf = PDF::loadView('salary.payslip.pdf', $payslip->toArray(), $employee);
            $safeName = preg_replace('/[^A-Za-z0-9_-]/', '_', (string) $monthYear);
            return $pdf->download("payslip_{$safeName}.pdf");
        }

        $item = PayrollBatchItem::with(['batch', 'employee.company', 'employee.department', 'employee.designation'])
            ->where('id', $id)
            ->where('employee_id', $employeeId)
            ->first();

        if (!$item) {
            // Fallback to legacy Payslip if ID belongs to payslips table
            $payslip = Payslip::where('id', $id)->where('employee_id', $employeeId)->firstOrFail();
            $request->merge(['source' => 'payslip']);
            return $this->download($request, $id);
        }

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

    /**
     * Get current month payslip and previous 3 months
     */
    public function currentAndPreviousPayslips(Request $request)
    {
        $user = $request->user();
        $employeeId = $user->id;
        $currentMonthYear = now()->format('Y-m');

        $financialYear = \App\Models\FinancialYear::where('is_current', 1)
            ->where('company_id', $user->company_id)
            ->first();

        if (!$financialYear) {
            $financialYear = \App\Models\FinancialYear::where('is_current', 1)->first();
        }

        $payslips = EmployeeAutomatedPayrollData::where('employee_id', $employeeId)
            ->where('financial_year_id', $financialYear ? $financialYear->id : null)
            ->where('status', 'declared') // Assuming locked or approved status
            ->orderBy('month_year', 'desc')
            ->get();

        $currentPayslip = null;
        $previousPayslips = collect();

        foreach ($payslips as $payslip) {
            if ($payslip->month_year === $currentMonthYear && !$currentPayslip) {
                $currentPayslip = [
                    'id' => $payslip->id,
                    'month_year' => $payslip->month_year,
                    'net_salary' => $payslip->net_salary,
                    'gross_earnings' => $payslip->gross_earnings,
                    'total_deductions' => $payslip->total_deductions,
                    'basic_salary' => $payslip->basic_salary,
                    'earnings' => $payslip->earnings_breakdown,
                    'deductions' => $payslip->deductions_breakdown,
                    'statutory' => $payslip->statutory_breakdown,
                ];
            } else {
                if ($previousPayslips->count() < 3) {
                    $previousPayslips->push([
                        'id' => $payslip->id,
                        'month_year' => $payslip->month_year,
                        'net_salary' => $payslip->net_salary,
                        'gross_earnings' => $payslip->gross_earnings,
                        'total_deductions' => $payslip->total_deductions,
                        'basic_salary' => $payslip->basic_salary,
                    ]);
                }
            }
        }

        return response()->json([
            'success' => true,
            'data' => [
                'current_month' => $currentPayslip ?: (object) [], // empty object if no current payslip
                'previous_months' => $previousPayslips
            ]
        ]);
    }
}
