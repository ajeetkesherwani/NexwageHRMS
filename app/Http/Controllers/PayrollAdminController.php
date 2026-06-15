<?php

namespace App\Http\Controllers;

use App\Models\PayrollBatch;
use App\Models\Employee;
use App\Models\SalaryComponent;
use App\Models\EmployeeSalaryStructure;
use App\Http\Controllers\Concerns\ResolvesPayrollCompanyContext;
use App\Jobs\ProcessPayrollBatchJob;
use App\Services\Payroll\GrossEarningService;
use App\Services\Payroll\PayrollMonthYearHelper;
use App\Services\Payroll\PayrollService;
use App\Services\Payroll\TaxableSalaryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;

class PayrollAdminController extends Controller
{
    use ResolvesPayrollCompanyContext;

    public function __construct(
        protected PayrollService $payrollService,
        protected GrossEarningService $grossEarningService,
        protected TaxableSalaryService $taxableSalaryService
    ) {
    }
    /**
     * Display a listing of payroll batches
     */
    protected function authorizePayrollAdmin(): void
    {
        $user = auth()->user();
        if (!$user) {
            abort(403);
        }
        if ($user->company_id || (int) $user->role_users_id === 1 || $user->can('view-payroll-batch') || $user->can('customize-setting')) {
            return;
        }
        if ($this->accessibleBranchCompanies()->isNotEmpty()) {
            return;
        }
        abort(403);
    }

    public function index(Request $request)
    {
        $this->authorizePayrollAdmin();
        $companies = $this->accessibleBranchCompanies();
        $companyId = $this->resolvePayrollCompanyId($request);

        $batches = PayrollBatch::when($companyId, fn($q) => $q->where('company_id', $companyId))
            ->when(!$companyId && (int) auth()->user()->role_users_id === 1, fn($q) => $q)
            ->latest()
            ->get();

        return view('payroll.admin.index', compact('batches', 'companies', 'companyId'));
    }

    public function dashboard()
    {
        return redirect()->route('payroll.admin.batches.index');
    }

    /**
     * Admin UI: calculate deductions by employee ID.
     */
    public function calculator(Request $request)
    {
        $this->authorizePayrollAdmin();
        $companies = $this->accessibleBranchCompanies();
        $companyId = $this->resolvePayrollCompanyId($request);

        $employees = Employee::when($companyId, fn($q) => $q->where('company_id', $companyId))
            ->where('is_active', 1)
            ->orderBy('first_name')
            ->get(['id', 'first_name', 'last_name', 'staff_id']);

        return view('payroll.admin.calculator', compact('employees', 'companies', 'companyId'));
    }

    /**
     * Create a new payroll batch
     */
    public function store(Request $request)
    {
        $this->authorizePayrollAdmin();
        $logged_user = auth()->user();
        $companyId = $this->resolvePayrollCompanyId($request);
        if (!$companyId) {
            return response()->json(['error' => __('Please select a branch company first.')], 422);
        }

        $validator = Validator::make($request->all(), [
            'month_year' => 'required|string', // e.g., April-2024
            'processing_date' => 'required|date',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()->all()]);
        }

        // Check if batch already exists
        $exists = PayrollBatch::where('company_id', $companyId)
            ->where('month_year', $request->month_year)
            ->exists();

        if ($exists) {
            return response()->json(['error' => 'Payroll batch for this month already exists.']);
        }

        $batch = PayrollBatch::create([
            'company_id' => $companyId,
            'month_year' => $request->month_year,
            'processing_date' => $request->processing_date,
            'status' => 'draft',
            'created_by' => $logged_user->id
        ]);

        return response()->json(['success' => 'Batch created successfully.', 'batch_id' => $batch->id]);
    }

    /**
     * Start Background Processing
     */
    public function process($id)
    {
        $batch = PayrollBatch::findOrFail($id);

        // Dispatch Background Job
        ProcessPayrollBatchJob::dispatch($batch->id);

        return response()->json(['success' => 'Payroll processing started in background.']);
    }

    /**
     * Add/Update Salary Structure for Employee
     */
    public function updateSalaryStructure(Request $request)
    {
        $logged_user = auth()->user();

        // Validation logic...
        // This would link employee to components with amounts

        return response()->json(['success' => 'Salary structure updated.']);
    }

    /**
     * Calculate deductions from employee ID only (preview, AJAX for admin).
     */
    public function calculateEmployee(Request $request)
    {
        $this->authorizePayrollAdmin();
        $logged_user = auth()->user();

        $validator = Validator::make($request->all(), [
            'employee_id' => 'required|integer|exists:employees,id',
            'month_year' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()->all()], 422);
        }

        $monthYear = $request->month_year ?: PayrollMonthYearHelper::formatFromDate(now());
        if ($request->month_year && !PayrollMonthYearHelper::isValid($monthYear)) {
            return response()->json(['errors' => [__('Invalid month year format.')]], 422);
        }

        $companyId = $this->resolvePayrollCompanyId($request);
        if ($companyId) {
            $employeeCompany = (int) Employee::where('id', $request->employee_id)->value('company_id');
            if ($employeeCompany !== $companyId) {
                return response()->json(['errors' => [__('Employee does not belong to the selected branch.')]], 422);
            }
        }

        try {
            $employeeId = (int) $request->employee_id;
            
            // DEBUG: Log the start of calculation
            \Log::info('📊 PAYROLL CALCULATION STARTED', [
                'employee_id' => $employeeId,
                'month_year' => $monthYear,
                'company_id' => $companyId,
                'user_id' => $logged_user->id,
            ]);
            
            $preview = $this->payrollService->previewByEmployeeId(
                $employeeId,
                $monthYear,
                $companyId
            );

            \Log::debug('📋 Payroll Preview Result', [
                'total_deductions' => $preview['total_deductions'] ?? null,
                'net_salary' => $preview['net_salary'] ?? null,
                'context_tax_regime' => $preview['context']['tax_regime'] ?? null,
            ]);

            $grossBreakdown = $this->grossEarningService->resolve($employeeId, $monthYear);
            
            \Log::debug('💰 Gross Earnings Breakdown', [
                'total' => $grossBreakdown['total'],
                'basic' => $grossBreakdown['basic'],
                'hra' => $grossBreakdown['hra'],
                'non_taxable_allowances' => $grossBreakdown['non_taxable_allowances'],
                'non_taxable_perquisites' => $grossBreakdown['non_taxable_perquisites'],
                'other_payments' => $grossBreakdown['other_payments'],
                'lop' => $grossBreakdown['lop'],
            ]);
            
            $taxableBreakdown = $this->taxableSalaryService->resolve(
                $employeeId,
                $monthYear,
                $preview['context']['tax_regime'] ?? null
            );

            $taxRegime = $preview['context']['tax_regime'] ?? 'old';
            $ptAmount = $preview['deduction_result']['pt'] ?? 0;
            $taxableSalary = $taxableBreakdown['total'];
            
            if ($taxRegime === 'old') {
                $taxableSalary = round(max(0, $taxableSalary - $ptAmount), 2);
            }

            $preview['gross_earning'] = $grossBreakdown['total'];
            $preview['gross_earning_breakdown'] = $grossBreakdown;
            $preview['taxable_salary'] = $taxableSalary;
            $preview['taxable_salary_breakdown'] = $taxableBreakdown;
            $preview['net_pay'] = round(max(0, $grossBreakdown['total'] - $preview['total_deductions']), 2);
            
            $taxBreakdownJson = $preview['deduction_result']['tax_breakdown_json'] ?? null;
            if ($taxBreakdownJson) {
                $taxBreakdownArray = json_decode($taxBreakdownJson, true);
                \Log::debug('🔍 Surcharge Separation Debug', [
                    'employee_id' => $employeeId,
                    'surcharge_normal' => $taxBreakdownArray['surcharge_normal'] ?? 0,
                    'surcharge_special' => $taxBreakdownArray['surcharge_special'] ?? 0,
                    'total_surcharge' => $taxBreakdownArray['surcharge'] ?? 0,
                ]);
            }

            // DEBUG: Log final calculation
            \Log::info('✅ PAYROLL CALCULATION COMPLETED', [
                'gross_earning' => $preview['gross_earning'],
                'total_deductions' => $preview['total_deductions'],
                'taxable_salary' => $preview['taxable_salary'],
                'net_pay' => $preview['net_pay'],
            ]);
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            return response()->json(['errors' => [$e->getMessage()]], $e->getStatusCode());
        }

        return response()->json([
            'success' => true,
            'data' => $preview,
        ]);
    }
}
