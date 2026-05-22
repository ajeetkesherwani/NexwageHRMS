<?php

namespace App\Http\Controllers\API\Payroll;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Services\Payroll\EmployeePayrollContextService;
use App\Services\Payroll\PayrollMonthYearHelper;
use App\Services\Payroll\PayrollService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class PayrollCalculationController extends Controller
{
    public function __construct(
        protected PayrollService $payrollService,
        protected EmployeePayrollContextService $employeeContext
    ) {}

    /**
     * Resolve employee payroll context from employee ID only.
     * GET /api/v1/admin/payroll/employee-context?employee_id=1&month_year=May-2026
     */
    public function employeeContext(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'employee_id' => 'required|integer|exists:employees,id',
            'month_year' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $employee = $this->authorizeEmployeeAccess((int) $request->employee_id);
        $monthYear = $request->month_year ?: PayrollMonthYearHelper::formatFromDate(now());

        if ($request->month_year && ! PayrollMonthYearHelper::isValid($monthYear)) {
            return response()->json(['success' => false, 'message' => __('Invalid month_year format.')], 422);
        }

        $context = $this->employeeContext->resolve($employee, $monthYear);

        return response()->json([
            'success' => true,
            'data' => $context,
        ]);
    }

    /**
     * Full deduction preview from employee ID (dry-run, no DB loan update).
     * POST /api/v1/admin/payroll/calculate-deductions
     */
    public function calculateDeductions(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'employee_id' => 'required|integer|exists:employees,id',
            'month_year' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $employee = $this->authorizeEmployeeAccess((int) $request->employee_id);
        $monthYear = $request->month_year ?: PayrollMonthYearHelper::formatFromDate(now());

        if ($request->month_year && ! PayrollMonthYearHelper::isValid($monthYear)) {
            return response()->json(['success' => false, 'message' => __('Invalid month_year format.')], 422);
        }

        $preview = $this->payrollService->previewByEmployeeId(
            $employee->id,
            $monthYear,
            auth()->user()->company_id
        );

        return response()->json([
            'success' => true,
            'data' => [
                'employee_id' => $employee->id,
                'month_year' => $monthYear,
                'context' => $preview['context'],
                'gross_earnings' => $preview['gross_earnings'],
                'basic_salary' => $preview['basic_salary'],
                'total_deductions' => $preview['total_deductions'],
                'net_salary' => $preview['net_salary'],
                'lop_days' => $preview['lop_days'],
                'earnings' => $preview['earnings'],
                'deductions' => $preview['deductions_breakdown'],
                'statutory' => $preview['statutory_breakdown'],
                'warnings' => $preview['deduction_result']['warnings'] ?? [],
            ],
        ]);
    }

    protected function authorizeEmployeeAccess(int $employeeId): Employee
    {
        $employee = Employee::findOrFail($employeeId);
        $user = auth()->user();

        if ($user->company_id && (int) $employee->company_id !== (int) $user->company_id) {
            abort(403, __('Employee not in your company.'));
        }

        return $employee;
    }
}
