<?php

namespace App\Services\Payroll;

use App\Models\Employee;
use App\Models\FinalSettlement;
use App\Services\Payroll\GratuityService;
use App\Services\Payroll\LeaveEncashmentService;
use App\Services\AuditService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class FinalSettlementService
{
    protected $gratuityService;
    protected $encashmentService;

    public function __construct(
        GratuityService $gratuityService,
        LeaveEncashmentService $encashmentService
    ) {
        $this->gratuityService = $gratuityService;
        $this->encashmentService = $encashmentService;
    }

    /**
     * Process Full & Final Settlement
     */
    public function processSettlement($employee_id, $lastWorkingDate, $otherDeductions = 0, $noticePeriodDeduction = 0)
    {
        $employee = Employee::findOrFail($employee_id);
        $basic = $employee->basic_salary;

        // 1. Calculate Unpaid Salary (Prorated for last month)
        $lwd = Carbon::parse($lastWorkingDate);
        $daysWorked = $lwd->day;
        $daysInMonth = $lwd->daysInMonth;
        $unpaidSalary = ($employee->basic_salary / $daysInMonth) * $daysWorked;

        // 2. Gratuity
        $gratuity = $this->gratuityService->calculateGratuity($basic, $employee->joining_date, $lastWorkingDate);

        // 3. Leave Encashment
        $encashment = $this->encashmentService->calculateEncashment($basic, $employee->encashable_leave_balance);

        // 4. Totals
        $netSettlement = ($unpaidSalary + $gratuity + $encashment) - ($otherDeductions + $noticePeriodDeduction);

        return DB::transaction(function() use ($employee, $lastWorkingDate, $unpaidSalary, $gratuity, $encashment, $noticePeriodDeduction, $otherDeductions, $netSettlement) {
            
            $settlement = FinalSettlement::updateOrCreate(
                ['employee_id' => $employee->id],
                [
                    'company_id' => $employee->company_id,
                    'last_working_date' => $lastWorkingDate,
                    'unpaid_salary' => $unpaidSalary,
                    'leave_encashment' => $encashment,
                    'gratuity_amount' => $gratuity,
                    'notice_period_deduction' => $noticePeriodDeduction,
                    'other_deductions' => $otherDeductions,
                    'net_settlement' => $netSettlement,
                    'status' => 'processed'
                ]
            );

            // Audit Log
            AuditService::log('Payroll', 'Final Settlement Processed', $settlement->id, null, $settlement->toArray());

            return $settlement;
        });
    }
}
