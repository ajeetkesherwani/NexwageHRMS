<?php

namespace App\Http\Controllers;

use App\Models\PayrollBatch;
use App\Models\Employee;
use App\Models\FinancialYear;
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
        $accessibleCompanyIds = $companies->pluck('id')->map(fn ($id) => (int) $id)->all();

        $batches = PayrollBatch::when($companyId, fn($q) => $q->where('company_id', $companyId))
            ->when(!$companyId && !empty($accessibleCompanyIds), fn($q) => $q->whereIn('company_id', $accessibleCompanyIds))
            ->when(!$companyId && empty($accessibleCompanyIds) && (int) auth()->user()->role_users_id !== 1, fn($q) => $q->whereRaw('1 = 0'))
            ->latest()
            ->get();

        $financialYears = FinancialYear::when($companyId, fn($q) => $q->where('company_id', $companyId))
            ->when(!$companyId && !empty($accessibleCompanyIds), fn($q) => $q->whereIn('company_id', $accessibleCompanyIds))
            ->orderByDesc('is_current')
            ->orderByDesc('start_date')
            ->get();

        return view('payroll.admin.index', compact('batches', 'companies', 'companyId', 'financialYears'));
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
        $companies = \App\Models\Company::accessibleFor(auth()->user())->where('is_active', 1)->orderBy('company_name')->get(['id', 'company_name']);
        $companyId = $request->filled('company_id') ? (int) $request->input('company_id') : null;
        $companyIds = $companyId ? [$companyId] : \App\Models\Company::accessibleIds(auth()->user());

        $employees = Employee::when(!empty($companyIds), fn($q) => $q->whereIn('company_id', $companyIds))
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
            'financial_year_id' => 'nullable|integer|exists:financial_years,id',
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

        $financialYearId = $request->filled('financial_year_id')
            ? (int) $request->input('financial_year_id')
            : null;

        if ($financialYearId) {
            $validFy = FinancialYear::where('id', $financialYearId)
                ->where('company_id', $companyId)
                ->exists();
            if (!$validFy) {
                return response()->json(['error' => __('Selected financial year does not belong to this branch.')], 422);
            }
        } else {
            $monthDate = Carbon::parse($request->month_year)->startOfMonth();
            $fy = FinancialYear::where('company_id', $companyId)
                ->whereDate('start_date', '<=', $monthDate)
                ->whereDate('end_date', '>=', $monthDate)
                ->first()
                ?? FinancialYear::where('company_id', $companyId)->where('is_current', 1)->first();
            $financialYearId = $fy?->id;
        }

        $batch = PayrollBatch::create([
            'company_id' => $companyId,
            'financial_year_id' => $financialYearId,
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
     * Regenerate an existing payroll batch (clears old items & re-processes)
     */
    public function regenerate($id)
    {
        $this->authorizePayrollAdmin();
        $batch = PayrollBatch::findOrFail($id);
        $allowedIds = \App\Models\Company::accessibleIds(auth()->user());
        if ((int) auth()->user()->role_users_id !== 1 && !in_array((int) $batch->company_id, $allowedIds, true)) {
            abort(403);
        }

        \App\Models\PayrollBatchItem::where('payroll_batch_id', $batch->id)->delete();
        $batch->update([
            'status' => 'draft',
            'total_earnings' => 0,
            'total_deductions' => 0,
            'net_payable' => 0,
        ]);

        ProcessPayrollBatchJob::dispatch($batch->id);

        return response()->json(['success' => 'Payroll batch regeneration started in background.']);
    }

    /**
     * Delete a payroll batch and its generated payslip items
     */
    public function destroy($id)
    {
        $this->authorizePayrollAdmin();
        $batch = PayrollBatch::findOrFail($id);
        $allowedIds = \App\Models\Company::accessibleIds(auth()->user());
        if ((int) auth()->user()->role_users_id !== 1 && !in_array((int) $batch->company_id, $allowedIds, true)) {
            abort(403);
        }

        \App\Models\PayrollBatchItem::where('payroll_batch_id', $batch->id)->delete();
        $batch->delete();

        return response()->json(['success' => 'Payroll batch deleted successfully.']);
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
            $allowedIds = $request->filled('company_id')
                ? [(int) $request->input('company_id')]
                : \App\Models\Company::accessibleIds(auth()->user());
            if (!in_array($employeeCompany, $allowedIds, true)) {
                return response()->json(['errors' => [__('Employee does not belong to the selected branch.')]], 422);
            }
        }

        try {
            $employeeId = (int) $request->employee_id;
            $employee = Employee::findOrFail($employeeId);
            
            // DEBUG: Log the start of calculation
            \Log::info('📊 PAYROLL CALCULATION STARTED', [
                'employee_id' => $employeeId,
                'month_year' => $monthYear,
                'company_id' => $companyId,
                'user_id' => $logged_user->id,
            ]);
            
            // Log approved income declarations before payroll calculation
            $approvedDeclarations = \App\Models\EmployeeTaxDeclaration::where('employee_id', $employeeId)
                ->where('status', 'approved')
                ->get();
            
            $declarationsByType = $approvedDeclarations->groupBy('income_type')->mapWithKeys(function ($group, $type) {
                return [
                    $type => [
                        'count' => $group->count(),
                        'total_declared' => $group->sum('declared_amount'),
                        'total_approved' => $group->sum('approved_amount'),
                    ]
                ];
            })->toArray();
            
            \Log::info('📋 APPROVED TAX DECLARATIONS SUMMARY', [
                'employee_id' => $employeeId,
                'total_declarations' => $approvedDeclarations->count(),
                'declarations_by_type' => $declarationsByType,
            ]);
            
            // Detailed breakdown of each declaration
            foreach ($approvedDeclarations as $dec) {
                $detailsInfo = 'No Details';
                if ($dec->details) {
                    $details = json_decode($dec->details, true);
                    if (is_array($details)) {
                        $detailsInfo = implode(', ', array_map(fn($k, $v) => "$k: $v", array_keys($details), array_values($details)));
                    }
                }
                
                \Log::debug('📌 DECLARATION DETAIL', [
                    'declaration_id' => $dec->id,
                    'income_type' => $dec->income_type,
                    'declared_amount' => $dec->declared_amount,
                    'approved_amount' => $dec->approved_amount,
                    'status' => $dec->status,
                    'details_breakdown' => $detailsInfo,
                    'description_excerpt' => substr($dec->description, 0, 100),
                ]);
            }
            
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
            
            \Log::info('💰 GROSS EARNINGS BREAKDOWN - SALARY COMPONENT ONLY', [
                'employee_id' => $employeeId,
                'basic_salary' => $grossBreakdown['basic'] ?? 0,
                'hra' => $grossBreakdown['hra'] ?? 0,
                'conveyance_allowance' => $grossBreakdown['conveyance_allowance'] ?? 0,
                'medical_allowance' => $grossBreakdown['medical_allowance'] ?? 0,
                'non_taxable_allowances' => $grossBreakdown['non_taxable_allowances'] ?? 0,
                'non_taxable_perquisites' => $grossBreakdown['non_taxable_perquisites'] ?? 0,
                'other_payments' => $grossBreakdown['other_payments'] ?? 0,
                'lop_deduction' => '-' . ($grossBreakdown['lop'] ?? 0),
                '===TOTAL_GROSS_SALARY===' => $grossBreakdown['total'],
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

            // STEP 1: Log BEFORE Other Income Declarations
            \Log::info('🔶 STEP 1: TAXABLE INCOME BEFORE OTHER INCOME DECLARATIONS', [
                'employee_id' => $employeeId,
                'gross_salary_total' => $grossBreakdown['total'],
                'taxable_salary_before_pt' => $taxableBreakdown['total'],
                'professional_tax_deduction' => $ptAmount,
                'taxable_salary_after_pt' => $taxableSalary,
                'tax_regime' => $taxRegime,
                '===INCOME_BEFORE_DECLARATIONS===' => $taxableSalary,
            ]);
            
            // STEP 2: Log Income Declaration Aggregation
            $otherIncomeTotal = 0;
            $pgbpTotal = 0;
            $housePropertyTotal = 0;
            $capitalGainsTotal = 0;
            
            foreach ($approvedDeclarations as $dec) {
                $amount = (float) ($dec->approved_amount > 0 ? $dec->approved_amount : $dec->declared_amount);
                
                if ($dec->income_type === 'other_income') {
                    if ($dec->details) {
                        try {
                            $components = json_decode($dec->details, true);
                            if (is_array($components)) {
                                $componentSum = array_sum($components);
                                $otherIncomeTotal += $componentSum;
                                \Log::debug('🔹 Other Income Breakdown', [
                                    'declaration_id' => $dec->id,
                                    'saving' => $components['saving'] ?? 0,
                                    'fd' => $components['fd'] ?? 0,
                                    'rd' => $components['rd'] ?? 0,
                                    'dividend' => $components['dividend'] ?? 0,
                                    'gift' => $components['gift'] ?? 0,
                                    'other' => $components['other'] ?? 0,
                                    'subtotal' => $componentSum,
                                ]);
                            }
                        } catch (\Exception $e) {
                            $otherIncomeTotal += $amount;
                            \Log::warning('Failed to parse other_income details', ['error' => $e->getMessage()]);
                        }
                    } else {
                        $otherIncomeTotal += $amount;
                    }
                } elseif ($dec->income_type === 'pgbp') {
                    $pgbpTotal += $amount;
                } elseif ($dec->income_type === 'house_property') {
                    $housePropertyTotal += $amount;
                } elseif ($dec->income_type === 'capital_gains') {
                    $capitalGainsTotal += $amount;
                }
            }
            
            $totalIncomeDeclarations = $otherIncomeTotal + $pgbpTotal + $housePropertyTotal + $capitalGainsTotal;
            
            \Log::info('🔷 STEP 2: INCOME DECLARATION BREAKDOWN', [
                'employee_id' => $employeeId,
                'pgbp_income' => $pgbpTotal,
                'house_property_income' => $housePropertyTotal,
                'capital_gains_income' => $capitalGainsTotal,
                'other_income_total' => $otherIncomeTotal,
                '===TOTAL_DECLARATIONS===' => $totalIncomeDeclarations,
            ]);
            
            // STEP 3: Log OVERALL Income After Declarations
            $overallIncome = $taxableSalary + $totalIncomeDeclarations;
            
            \Log::info('🔵 STEP 3: OVERALL TAXABLE INCOME (SALARY + ALL DECLARATIONS)', [
                'employee_id' => $employeeId,
                'salary_income' => $taxableSalary,
                'income_declarations_total' => $totalIncomeDeclarations,
                '---BREAKDOWN---' => [
                    'salary' => $taxableSalary,
                    'pgbp' => $pgbpTotal,
                    'house_property' => $housePropertyTotal,
                    'capital_gains' => $capitalGainsTotal,
                    'other_income' => $otherIncomeTotal,
                ],
                '===OVERALL_TAXABLE_INCOME===' => $overallIncome,
            ]);

            $preview['gross_earning'] = $preview['gross_earnings'] ?? $grossBreakdown['total'];
            $preview['gross_earning_breakdown'] = $grossBreakdown;
            $preview['taxable_salary'] = $taxableSalary;
            $preview['taxable_salary_breakdown'] = $taxableBreakdown;
            // net_pay is correctly computed inside PayrollService (gross_earnings - total_deductions), which already includes LOP in total_deductions.
            $preview['net_pay'] = $preview['net_salary'];
            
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
                'employee_id' => $employeeId,
                'gross_earning' => $preview['gross_earning'],
                'total_deductions' => $preview['total_deductions'],
                'taxable_salary_after_pt' => $preview['taxable_salary'],
                'overall_income_with_declarations' => $overallIncome,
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
