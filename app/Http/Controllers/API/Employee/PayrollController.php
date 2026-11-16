<?php

namespace App\Http\Controllers\API\Employee;

use App\Http\Controllers\Controller;
use App\Models\PayrollBatchItem;
use App\Models\EmployeeAutomatedPayrollData;
use App\Services\Payroll\PayrollMonthYearHelper;
use App\Services\Payroll\PayrollService;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf as PDF;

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
     * Get list of payslips for authenticated employee
     */
    public function index(Request $request)
    {
        $employeeId = ($request->user()->emp_id ?: $request->user()->id); // Mapping from User to Employee

        $payslips = PayrollBatchItem::with('batch')
            ->where('employee_id', $employeeId)
            ->whereHas('batch', function ($q) {
                $q->where('status', 'locked'); // Only show locked/confirmed payroll
            })
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'data' => $payslips->map(function ($item) {
                return [
                    'id' => $item->id,
                    'month_year' => $item->batch->month_year,
                    'net_salary' => $item->net_salary,
                    'gross_earnings' => $item->gross_earnings,
                    'total_deductions' => $item->total_deductions,
                    'processing_date' => $item->batch->processing_date,
                ];
            })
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
     * Get Secure Signed URL for Payslip Download
     */
    public function download(Request $request, $id)
    {
        $employeeId = ($request->user()->emp_id ?: $request->user()->id);
        $companyId = $request->user()->company_id;

        $item = PayrollBatchItem::with('batch')
            ->where('id', $id)
            ->where('employee_id', $employeeId)
            ->firstOrFail();

        // 1. Storage hardening (assuming files moved to private/)
        $filePath = "private/payroll/payslips/payslip_{$id}.pdf";

        // 2. Generate Temporary Signed URL (5 minutes)
        $url = \URL::temporarySignedRoute(
            'api.download.private',
            now()->addMinutes(5),
            [
                'file' => $filePath,
                'company_id' => $companyId,
                'employee_id' => $employeeId
            ]
        );

        return response()->json([
            'success' => true,
            'download_url' => $url
        ]);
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
