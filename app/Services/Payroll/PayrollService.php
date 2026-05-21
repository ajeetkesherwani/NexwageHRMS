<?php

namespace App\Services\Payroll;

use App\Models\Employee;
use App\Models\PayrollBatch;
use App\Models\PayrollBatchItem;
use App\Models\SalaryComponent;
use App\Models\EmployeeSalaryStructure;
use App\Models\SalaryArrear;
use App\Services\Payroll\StatutoryService;
use App\Services\Payroll\AttendanceIntegrationService;
use App\Services\Payroll\TaxService;
use App\Services\Payroll\LoanService;
use App\Services\Payroll\VariablePayService;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class PayrollService
{
    protected $statutoryService;
    protected $attendanceService;
    protected $taxService;
    protected $loanService;
    protected $variablePayService;

    public function __construct(
        StatutoryService $statutoryService,
        AttendanceIntegrationService $attendanceService,
        TaxService $taxService,
        LoanService $loanService,
        VariablePayService $variablePayService
    ) {
        $this->statutoryService = $statutoryService;
        $this->attendanceService = $attendanceService;
        $this->taxService = $taxService;
        $this->loanService = $loanService;
        $this->variablePayService = $variablePayService;
    }

    /**
     * Process Payroll for a specific employee in a batch
     */
    public function processEmployee($batch, $employee_id)
    {
        $employee = Employee::findOrFail($employee_id);
        $month_year = $batch->month_year;
        $date = Carbon::parse($month_year);
        $daysInMonth = $date->daysInMonth;

        // 0. Financial Year Context
        $fy = $batch->financialYear;
        $remainingMonths = ($fy) ? $date->diffInMonths(Carbon::parse($fy->end_date)) + 1 : 12;

        // 1. Get Employee Salary Structure
        $structures = EmployeeSalaryStructure::where('employee_id', $employee_id)
            ->where('is_active', true)
            ->with('salaryComponent')
            ->get();

        // 2. Integration: LOP & Attendance
        $lopDays = $this->attendanceService->calculateLOPDays($employee_id, $month_year);
        $paidDays = $daysInMonth - $lopDays;
        $prorateFactor = $paidDays / $daysInMonth;

        $earnings = [];
        $deductions = [];
        $statutory = [];
        
        $grossEarnings = 0;
        $totalDeductions = 0;
        $basicSalary = 0;

        // 3. Process Earnings
        foreach ($structures->where('salaryComponent.type', 'earning') as $struct) {
            $amount = $struct->amount;
            
            // Prorate logic if applicable (usually Basic, HRA are prorated)
            $calculatedAmount = round($amount * $prorateFactor, 2);
            
            $earnings[$struct->salaryComponent->code] = [
                'name' => $struct->salaryComponent->name,
                'fixed_amount' => $amount,
                'calculated_amount' => $calculatedAmount
            ];

            if ($struct->salaryComponent->code === 'BASIC') {
                $basicSalary = $calculatedAmount;
            }

            $grossEarnings += $calculatedAmount;
        }

        // 4. Bonus / Variable Pay Integration
        $variablePayments = $this->variablePayService->getPendingPayments($employee_id, $month_year);
        foreach ($variablePayments as $vp) {
            $grossEarnings += $vp->amount;
            $earnings['VAR_' . $vp->id] = [
                'name' => $vp->type . ' (Variable)',
                'fixed_amount' => $vp->amount,
                'calculated_amount' => $vp->amount
            ];
        }

        // 5. Arrears Integration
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
                'calculated_amount' => $arrear->amount
            ];
            // Arrears are usually excluded from basic for PF/ESI calculations unless specified
        }

        // 6. YTD Calculations (For accurate TDS)
        $ytdTaxDeducted = PayrollBatchItem::where('employee_id', $employee_id)
            ->whereHas('batch', function($q) use ($fy) {
                $q->where('financial_year_id', $fy->id)->where('status', 'locked');
            })
            ->sum(DB::raw("JSON_UNQUOTE(JSON_EXTRACT(statutory_breakdown, '$.TDS.amount'))"));

        // 7. Statutory Deductions
        $pf = $this->statutoryService->calculatePF($basicSalary);
        $esi = $this->statutoryService->calculateESI($grossEarnings);
        $pt = $this->statutoryService->calculatePT($grossEarnings, $employee->professional_tax_state ?? 'default', $employee->company_id);

        // 8. TDS (Income Tax) - Projected Annual with YTD consideration
        $projectedAnnualGross = $grossEarnings * 12; // Simple projection for now
        $tdsMonthly = $this->taxService->calculateTDS(
            $projectedAnnualGross, 
            $ytdTaxDeducted,
            $remainingMonths,
            $employee->tax_regime ?? 'new'
        );

        $statutory['PF'] = ['name' => 'Provident Fund', 'amount' => $pf];
        $statutory['ESI'] = ['name' => 'Employee State Insurance', 'amount' => $esi];
        $statutory['PT'] = ['name' => 'Professional Tax', 'amount' => $pt];
        $statutory['TDS'] = ['name' => 'Income Tax (TDS)', 'amount' => $tdsMonthly];

        $totalDeductions += ($pf + $esi + $pt + $tdsMonthly);

        // 9. Loan EMI Integration
        $loanEmi = $this->loanService->processDeduction($employee_id, $month_year);
        if ($loanEmi > 0) {
            $deductions['LOAN_EMI'] = [
                'name' => 'Loan EMI',
                'amount' => $loanEmi
            ];
            $totalDeductions += $loanEmi;
        }

        // 10. Process Other Deductions from Structure
        foreach ($structures->where('salaryComponent.type', 'deduction') as $struct) {
            $amount = $struct->amount;
            $deductions[$struct->salaryComponent->code] = [
                'name' => $struct->salaryComponent->name,
                'amount' => $amount
            ];
            $totalDeductions += $amount;
        }

        // 9. Employer Cost (Internal)
        $employerStatutory = $this->statutoryService->calculateEmployerContributions($basicSalary, $grossEarnings);

        // 10. Net Salary
        $netSalary = $grossEarnings - $totalDeductions;

        // 11. Save to Batch Item
        return PayrollBatchItem::updateOrCreate(
            ['payroll_batch_id' => $batch->id, 'employee_id' => $employee_id],
            [
                'basic_salary' => $basicSalary,
                'gross_earnings' => $grossEarnings,
                'total_deductions' => $totalDeductions,
                'net_salary' => $netSalary,
                'lop_days' => $lopDays,
                'lop_amount' => round(($grossEarnings / $daysInMonth) * $lopDays, 2),
                'earnings_breakdown' => $earnings,
                'deductions_breakdown' => $deductions,
                'statutory_breakdown' => array_merge($statutory, $employerStatutory),
                'ytd_earnings' => $grossEarnings + $ytdTaxDeducted, // Just for storage
                'ytd_tax_deducted' => $ytdTaxDeducted,
                'taxable_income' => $projectedAnnualGross,
                'tax_regime' => $employee->tax_regime ?? 'new',
                'remaining_months' => $remainingMonths
            ]
        );
    }

    /**
     * Re-calculate Batch Totals
     */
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
