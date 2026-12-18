<?php

namespace App\Services\Payroll;

use App\Models\Employee;
use App\Models\FinancialYear;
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
    ) {
    }

    /**
     * Preview payroll for one employee (no batch save, no loan balance update).
     */
    public function previewByEmployeeId(int $employeeId, ?string $monthYear = null, ?int $companyId = null): array
    {
        $employee = Employee::findOrFail($employeeId);
        if ($companyId && (int) $employee->company_id !== (int) $companyId) {
            $accessibleIds = auth()->check() ? \App\Models\Company::accessibleIds(auth()->user()) : [];
            if (!in_array((int) $employee->company_id, $accessibleIds, true)) {
                abort(403, __('Employee does not belong to this company.'));
            }
        }

        $monthYear = $monthYear ?: PayrollMonthYearHelper::formatFromDate(now());
        $monthDate = Carbon::parse($monthYear)->startOfMonth();
        $fy = FinancialYear::where('company_id', $employee->company_id)
            ->whereDate('start_date', '<=', $monthDate)
            ->whereDate('end_date', '>=', $monthDate)
            ->first()
            ?? FinancialYear::where('company_id', $employee->company_id)->where('is_current', 1)->first();

        $batch = new PayrollBatch([
            'company_id' => $employee->company_id,
            'financial_year_id' => $fy?->id,
            'month_year' => $monthYear,
            'status' => 'draft',
        ]);
        if ($fy) {
            $batch->setRelation('financialYear', $fy);
        }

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
        if (!$fy) {
            $monthStart = $date->copy()->startOfMonth();
            $fy = FinancialYear::where('company_id', $employee->company_id)
                ->whereDate('start_date', '<=', $monthStart)
                ->whereDate('end_date', '>=', $monthStart)
                ->first()
                ?? FinancialYear::where('company_id', $employee->company_id)->where('is_current', 1)->first();
        }
        $fyEndMonth = $fy && $fy->end_date
            ? Carbon::parse($fy->end_date)->startOfMonth()
            : ($date->month >= 4
                ? Carbon::create($date->year + 1, 3, 1)->startOfMonth()
                : Carbon::create($date->year, 3, 1)->startOfMonth());
        $remainingMonths = max(1, $date->copy()->startOfMonth()->diffInMonths($fyEndMonth) + 1);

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

        // For preview transparency: show LOP as an explicit deduction line item.
        // Earnings are already prorated, so this is display-only (do NOT subtract again).
        $fullMonthFixedPackage = $this->salaryPackage->buildEarnings($employee, $month_year, $structures, 1.0);
        $fullMonthGross = (float) ($fullMonthFixedPackage['gross'] ?? 0);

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
        $extrasTotal = 0.0;
        $variableTaxableTotal = 0.0;
        foreach ($variablePayments as $vp) {
            $grossEarnings += $vp->amount;
            $extrasTotal += (float) $vp->amount;
            $earnings['VAR_' . $vp->id] = [
                'name' => $vp->type . ' (Variable)',
                'fixed_amount' => $vp->amount,
                'calculated_amount' => $vp->amount,
            ];
            
            $type = strtolower($vp->type);
            if (in_array($type, ['bonus', 'incentive'])) {
                $variableTaxableTotal += (float) $vp->amount;
            }
        }

        $arrears = SalaryArrear::where('employee_id', $employee_id)
            ->where('is_processed', false)
            ->get();

        foreach ($arrears as $arrear) {
            $grossEarnings += $arrear->amount;
            $extrasTotal += (float) $arrear->amount;
            $variableTaxableTotal += (float) $arrear->amount;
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

        $fullMonthGrossWithExtras = round($fullMonthGross + $extrasTotal, 2);
        $lopDeductionAmount = round(max(0, $fullMonthGrossWithExtras - (float) $grossEarnings), 2);

        $ytdTaxDeducted = (float) PayrollBatchItem::where('employee_id', $employee_id)
            ->whereHas('batch', function ($q) use ($fy) {
                if ($fy) {
                    $q->where('financial_year_id', $fy->id)->where('status', 'locked');
                }
            })
            ->sum(DB::raw("COALESCE(JSON_UNQUOTE(JSON_EXTRACT(statutory_breakdown, '$.TDS.amount')), 0)"));

        $structureContext = array_merge($context, [
            'basic_salary' => $package['salary_basic'] ? (float) $package['salary_basic']->basic_salary : $context['basic_salary'],
        ]);

        $proratedStructures = $this->prorateStructuresForDeductions(
            $structures,
            $prorateFactor,
            $basicSalary,
            $structureContext
        );

        $unproratedStructures = $this->prorateStructuresForDeductions(
            $structures,
            1.0,
            (float) ($structureContext['basic_salary'] ?? $basicSalary),
            $structureContext
        );

        $fullMonthBasic = (float) ($structureContext['basic_salary'] ?? 0);
        $fullMonthGross = $this->salaryPackage->buildEarnings($employee, $month_year, $structures, 1.0)['gross'];


        $deductionContext = array_merge($context, [
            'statutory_attendance' => [
                'paid_days' => round($paidDays, 2),
                'working_days' => (float) $daysInMonth,
                'lop_days' => $lopDays,
                'lop_amount' => $lopDeductionAmount,
            ],
            'unprorated_pf_base' => $this->deductionCalculationService->resolveEarningBase(
                $unproratedStructures,
                'is_pf_applicable',
                $fullMonthBasic,
                ['earnings' => $fullMonthFixedPackage['earnings'] ?? []]
            ),
            'unprorated_esi_base' => $this->deductionCalculationService->resolveEarningBase(
                $unproratedStructures,
                'is_esic_applicable',
                $fullMonthGross,
                ['earnings' => $fullMonthFixedPackage['earnings'] ?? []]
            ),
            'earnings' => $earnings,
        ]);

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
            $deductionContext,
            $variableTaxableTotal
        );

        foreach ($deductionResult['warnings'] as $warning) {
            Log::warning('Payroll deduction warning', [
                'employee_id' => $employee_id,
                'batch_id' => $batch->id ?? null,
                'message' => $warning,
            ]);
        }

        $totalDeductions = $deductionResult['total'] + $lopDeductionAmount;
        $netSalary = round($fullMonthGrossWithExtras - $totalDeductions, 2);

        $statutoryBreakdown = array_merge(
            $deductionResult['statutory'],
            $deductionResult['employer_statutory'],
            ['EMPLOYEE_CONTEXT' => $context]
        );

        $payload = [
            'context' => $context,
            'earnings' => $earnings,
            'deduction_result' => $deductionResult,
            'gross_earnings' => round($fullMonthGrossWithExtras, 2),
            'full_month_gross_earnings' => $fullMonthGrossWithExtras,
            'basic_salary' => $basicSalary,
            'total_deductions' => $totalDeductions,
            'net_salary' => $netSalary,
            'lop_days' => $lopDays,
            'lop_deduction_amount' => $lopDeductionAmount,
            'statutory_breakdown' => $statutoryBreakdown,
            'deductions_breakdown' => $this->withLopDeductionLine(
                $deductionResult['deductions'],
                $lopDays,
                $lopDeductionAmount
            ),
        ];

        if ($dryRun) {
            return $payload;
        }

        $batchItem = PayrollBatchItem::updateOrCreate(
            ['payroll_batch_id' => $batch->id, 'employee_id' => $employee_id],
            [
                'basic_salary' => $basicSalary,
                'gross_earnings' => $fullMonthGrossWithExtras,
                'total_deductions' => $totalDeductions,
                'net_salary' => $netSalary,
                'lop_days' => $lopDays,
                'lop_amount' => $lopDeductionAmount,
                'earnings_breakdown' => $earnings,
                'deductions_breakdown' => $payload['deductions_breakdown'],
                'statutory_breakdown' => $statutoryBreakdown,
                'ytd_earnings' => $fullMonthGrossWithExtras,
                'ytd_tax_deducted' => $ytdTaxDeducted + $deductionResult['tds'],
                'taxable_income' => $deductionResult['projected_annual_taxable'],
                'tax_regime' => $context['tax_regime'],
                'remaining_months' => $remainingMonths,
            ]
        );

        $payload['batch_item'] = $batchItem;

        if ($variableTaxableTotal > 0 && !$dryRun) {
            \App\Models\EmployeeVariableTaxAudit::updateOrCreate(
                [
                    'employee_id' => $employee_id,
                    'month_year' => $month_year,
                    'payroll_batch_id' => $batch->id,
                ],
                [
                    'financial_year_id' => $fy ? $fy->id : ($batch->financial_year_id ?? null),
                    'variable_taxable_total' => $variableTaxableTotal,
                    'advance_tax_amount' => $deductionResult['advance_tax_on_variable'] ?? 0,
                    'new_yearly_projection' => $deductionResult['projected_annual_taxable'] ?? 0,
                    'total_annual_tax' => $deductionResult['total_annual_tax'] ?? 0,
                    'tax_already_paid' => $ytdTaxDeducted,
                    'adjusted_monthly_tds' => $deductionResult['adjusted_monthly_tds'] ?? 0,
                    'current_month_tds' => $deductionResult['tds'] ?? 0,
                ]
            );
        }

        return $payload;
    }

    protected function withLopDeductionLine(array $deductions, float $lopDays, float $lopAmount): array
    {
        if ($lopDays <= 0 || $lopAmount <= 0) {
            return $deductions;
        }

        return array_merge([
            'LOP' => [
                'name' => __('Leave Deduction (LOP)') . ' - ' . round($lopDays, 2) . ' ' . __('day(s)'),
                'amount' => round($lopAmount, 2),
            ],
        ], $deductions);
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
