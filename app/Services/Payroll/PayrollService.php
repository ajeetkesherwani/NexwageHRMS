<?php

namespace App\Services\Payroll;

use App\Models\Employee;
use App\Models\PayrollBatch;
use App\Models\PayrollBatchItem;
use App\Models\EmployeeSalaryStructure;
use App\Models\SalaryArrear;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class PayrollService
{
    public function __construct(
        protected StatutoryService $statutoryService,
        protected AttendanceIntegrationService $attendanceService,
        protected TaxService $taxService,
        protected LoanService $loanService,
        protected VariablePayService $variablePayService,
        protected DeductionCalculationService $deductionCalculationService,
        protected EmployeePayrollContextService $employeeContext,
        protected EmployeeSalaryPackageService $salaryPackage
    ) {}

    /**
     * Preview payroll for one employee (no batch save, no loan balance update).
     */
    public function previewByEmployeeId(int $employeeId, ?string $monthYear = null, ?int $companyId = null): array
    {
        $employee = Employee::findOrFail($employeeId);
        if ($companyId && (int) $employee->company_id !== (int) $companyId) {
            abort(403, __('Employee does not belong to this company.'));
        }

        $monthYear = $monthYear ?: PayrollMonthYearHelper::formatFromDate(now());
        $batch = new PayrollBatch([
            'company_id' => $employee->company_id,
            'month_year' => $monthYear,
            'status' => 'draft',
        ]);

        return $this->buildEmployeePayroll($employee, $batch, true);
    }

    public function processEmployee($batch, $employee_id)
    {
        $employee = Employee::with(['company', 'location'])->findOrFail($employee_id);
        $this->employeeContext->syncDerivedFields($employee, $batch->month_year);
        $employee->refresh();

        $result = $this->buildEmployeePayroll($employee, $batch, false);

        return $result['batch_item'];
    }

    /**
     * @return array{batch_item?: PayrollBatchItem, context: array, earnings: array, deduction_result: array, gross_earnings: float, net_salary: float}
     */
    protected function buildEmployeePayroll(Employee $employee, PayrollBatch $batch, bool $dryRun): array
    {
        $employee_id = $employee->id;
        $month_year = $batch->month_year;
        $context = $this->employeeContext->resolve($employee, $month_year);

        $date = Carbon::parse($month_year);
        $daysInMonth = $date->daysInMonth;

        $fy = $batch->financialYear ?? null;
        $remainingMonths = ($fy) ? $date->diffInMonths(Carbon::parse($fy->end_date)) + 1 : 12;

        $structures = EmployeeSalaryStructure::where('employee_id', $employee_id)
            ->where('is_active', true)
            ->with('salaryComponent')
            ->get();

        $lopDays = $this->attendanceService->calculateLOPDays($employee_id, $month_year);
        $paidDays = $daysInMonth - $lopDays;
        $prorateFactor = $daysInMonth > 0 ? $paidDays / $daysInMonth : 1;

        $package = $this->salaryPackage->buildEarnings($employee, $month_year, $structures, $prorateFactor);
        $earnings = $package['earnings'];
        $grossEarnings = $package['gross'];
        $basicSalary = $package['basic_salary'];

        if ($grossEarnings <= 0 && $context['basic_salary'] > 0) {
            $basicSalary = round($context['basic_salary'] * $prorateFactor, 2);
            $grossEarnings = $basicSalary;
            $earnings['BASIC'] = [
                'name' => __('Basic Salary'),
                'fixed_amount' => $context['basic_salary'],
                'calculated_amount' => $basicSalary,
                'source' => $context['basic_source'],
            ];
        }

        $variablePayments = $this->variablePayService->getPendingPayments($employee_id, $month_year);
        foreach ($variablePayments as $vp) {
            $grossEarnings += $vp->amount;
            $earnings['VAR_' . $vp->id] = [
                'name' => $vp->type . ' (Variable)',
                'fixed_amount' => $vp->amount,
                'calculated_amount' => $vp->amount,
            ];
        }

        $arrears = SalaryArrear::where('employee_id', $employee_id)
            ->where('is_processed', false)
            ->get();

        foreach ($arrears as $arrear) {
            $grossEarnings += $arrear->amount;
            $from = $arrear->from_month ?: $arrear->month_year_for;
            $to = $arrear->to_month ?: $from;
            $period = $from === $to ? $from : $from . ' to ' . $to;
            $label = (float) $arrear->amount < 0 || $arrear->arrear_type === 'recovery'
                ? 'Arrear Recovery'
                : 'Arrear';
            $earnings['ARREAR_' . $arrear->id] = [
                'name' => $label . ($arrear->component ? ' - ' . $arrear->component : '') . ' (' . $period . ')',
                'fixed_amount' => $arrear->amount,
                'calculated_amount' => $arrear->amount,
            ];
        }

        $ytdTaxDeducted = (float) PayrollBatchItem::where('employee_id', $employee_id)
            ->whereHas('batch', function ($q) use ($fy) {
                if ($fy) {
                    $q->where('financial_year_id', $fy->id)->where('status', 'locked');
                }
            })
            ->sum(DB::raw("COALESCE(JSON_UNQUOTE(JSON_EXTRACT(statutory_breakdown, '$.TDS.amount')), 0)"));

        $proratedStructures = $this->prorateStructuresForDeductions(
            $structures,
            $prorateFactor,
            $basicSalary,
            array_merge($context, ['basic_salary' => $package['salary_basic'] ? (float) $package['salary_basic']->basic_salary : $context['basic_salary']])
        );

        $employeeForDeductions = clone $employee;
        $employeeForDeductions->professional_tax_state = $context['professional_tax_state'];
        $employeeForDeductions->hra_residence_city_type = $context['hra_residence_city_type'];

        $deductionResult = $this->deductionCalculationService->calculate(
            $employeeForDeductions,
            $batch,
            $basicSalary,
            $grossEarnings,
            $proratedStructures,
            $ytdTaxDeducted,
            (int) $remainingMonths,
            $month_year,
            $dryRun,
            $context
        );

        foreach ($deductionResult['warnings'] as $warning) {
            Log::warning('Payroll deduction warning', [
                'employee_id' => $employee_id,
                'batch_id' => $batch->id ?? null,
                'message' => $warning,
            ]);
        }

        $totalDeductions = $deductionResult['total'];
        $netSalary = round($grossEarnings - $totalDeductions, 2);

        $statutoryBreakdown = array_merge(
            $deductionResult['statutory'],
            $deductionResult['employer_statutory'],
            ['EMPLOYEE_CONTEXT' => $context]
        );

        $payload = [
            'context' => $context,
            'earnings' => $earnings,
            'deduction_result' => $deductionResult,
            'gross_earnings' => round($grossEarnings, 2),
            'basic_salary' => $basicSalary,
            'total_deductions' => $totalDeductions,
            'net_salary' => $netSalary,
            'lop_days' => $lopDays,
            'statutory_breakdown' => $statutoryBreakdown,
            'deductions_breakdown' => $deductionResult['deductions'],
        ];

        if ($dryRun) {
            return $payload;
        }

        $batchItem = PayrollBatchItem::updateOrCreate(
            ['payroll_batch_id' => $batch->id, 'employee_id' => $employee_id],
            [
                'basic_salary' => $basicSalary,
                'gross_earnings' => $grossEarnings,
                'total_deductions' => $totalDeductions,
                'net_salary' => $netSalary,
                'lop_days' => $lopDays,
                'lop_amount' => round(($grossEarnings / max(1, $daysInMonth)) * $lopDays, 2),
                'earnings_breakdown' => $earnings,
                'deductions_breakdown' => $deductionResult['deductions'],
                'statutory_breakdown' => $statutoryBreakdown,
                'ytd_earnings' => $grossEarnings,
                'ytd_tax_deducted' => $ytdTaxDeducted + $deductionResult['tds'],
                'taxable_income' => $deductionResult['projected_annual_taxable'],
                'tax_regime' => $context['tax_regime'],
                'remaining_months' => $remainingMonths,
            ]
        );

        $payload['batch_item'] = $batchItem;

        return $payload;
    }

    protected function prorateStructuresForDeductions($structures, float $prorateFactor, float $basicSalary, array $context)
    {
        return $structures->map(function ($struct) use ($prorateFactor, $basicSalary, $context) {
            $clone = clone $struct;
            if ($struct->salaryComponent?->type === 'earning') {
                $base = (float) $struct->amount;
                if ($struct->salaryComponent->code === 'BASIC' && $base <= 0) {
                    $base = $context['basic_salary'];
                }
                $clone->amount = round($base * $prorateFactor, 2);
            }
            if ($struct->salaryComponent?->code === 'BASIC' && $basicSalary > 0) {
                $clone->amount = $basicSalary;
            }

            return $clone;
        });
    }

    public function updateBatchTotals($batchId)
    {
        $batch = PayrollBatch::findOrFail($batchId);
        $items = $batch->items();

        $batch->total_earnings = $items->sum('gross_earnings');
        $batch->total_deductions = $items->sum('total_deductions');
        $batch->net_payable = $items->sum('net_salary');
        $batch->save();
    }
}
