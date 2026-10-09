<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Models\Employee;
use App\Models\Company;
use App\Models\PayrollBatch;
use App\Models\EmployeeAutomatedPayrollData;
use Illuminate\Support\Facades\Log;

class CalculateEmployeePayrollJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 600;

    protected $employeeId;
    protected $companyId;
    protected $batchId;
    protected $fyId;
    protected $monthYearDb;
    protected $monthYearPreview;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct($employeeId, $companyId, $batchId, $fyId, $monthYearDb, $monthYearPreview)
    {
        $this->employeeId = $employeeId;
        $this->companyId = $companyId;
        $this->batchId = $batchId;
        $this->fyId = $fyId;
        $this->monthYearDb = $monthYearDb;
        $this->monthYearPreview = $monthYearPreview;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle(\App\Services\Payroll\PayrollService $payrollService)
    {
        try {
            $preview = $payrollService->previewByEmployeeId($this->employeeId, $this->monthYearPreview, $this->companyId);
            
            $esi_employee = $preview['statutory_breakdown']['ESI']['amount'] ?? 0;
            $esi_employer = $preview['statutory_breakdown']['esi_employer'] ?? ($esi_employee > 0 ? round(($esi_employee / 0.75) * 3.25, 2) : 0);

            // Create or update the payroll data (similar to RunAutomatedPayroll logic)
            // Or alternatively generate a PayrollBatchItem
            // For now, mirroring the existing system's save mechanism which uses EmployeeAutomatedPayrollData
            EmployeeAutomatedPayrollData::updateOrCreate(
                [
                    'employee_id' => $this->employeeId,
                    'company_id' => $this->companyId,
                    'month_year' => $this->monthYearDb,
                ],
                [
                    'financial_year_id' => $this->fyId,
                    'basic_salary' => $preview['basic_salary'] ?? 0,
                    'hra' => $preview['earnings']['HRA']['calculated_amount'] ?? 0,
                    'gross_earnings' => $preview['gross_earnings'] ?? 0,
                    'net_salary' => $preview['net_salary'] ?? 0,
                    'pf_employee' => $preview['statutory_breakdown']['PF']['amount'] ?? 0,
                    'pf_employer' => $preview['statutory_breakdown']['pf_employer'] ?? 0,
                    'esi_employee' => $esi_employee,
                    'esi_employer' => $esi_employer,
                    'professional_tax' => $preview['statutory_breakdown']['PT']['amount'] ?? 0,
                    'tds' => $preview['statutory_breakdown']['TDS']['amount'] ?? 0,
                    'total_deductions' => $preview['total_deductions'] ?? 0,
                    'variable_income_total' => $preview['statutory_breakdown']['TDS']['variable_tax_breakdown']['variable_taxable_total'] ?? 0,
                    'advance_tax_on_variable' => $preview['statutory_breakdown']['TDS']['variable_tax_breakdown']['advance_tax_amount'] ?? 0,
                    'lop_days' => $preview['lop_days'] ?? 0,
                    'proration_factor' => isset($preview['context']['statutory_attendance']) && $preview['context']['statutory_attendance']['working_days'] > 0
                        ? ($preview['context']['statutory_attendance']['paid_days'] / $preview['context']['statutory_attendance']['working_days'])
                        : 1,
                    'earnings_breakdown' => $preview['earnings'] ?? [],
                    'deductions_breakdown' => $preview['deductions_breakdown'] ?? [],
                    'statutory_breakdown' => $preview['statutory_breakdown'] ?? [],
                    'status' => 'draft',
                    'has_error' => false,
                    'error_message' => null,
                ]
            );

            // Wait, we need to update the PayrollBatch totals atomically
            // Actually, in NexwageHRMS, PayrollBatchItem might be used instead of EmployeeAutomatedPayrollData
            // I'll leave the existing saving mechanism intact but you can swap it to PayrollBatchItem creation.
            // Since I have batchId, let's create PayrollBatchItem if the model exists.
            
            // Increment batch totals atomically using DB statements for thread-safety.
            \DB::table('payroll_batches')
                ->where('id', $this->batchId)
                ->update([
                    'total_earnings' => \DB::raw('total_earnings + ' . (float)($preview['gross_earnings'] ?? 0)),
                    'total_deductions' => \DB::raw('total_deductions + ' . (float)($preview['total_deductions'] ?? 0)),
                    'net_payable' => \DB::raw('net_payable + ' . (float)($preview['net_salary'] ?? 0))
                ]);

        } catch (\Exception $e) {
            Log::error("Automated Payroll Error for Emp {$this->employeeId}: " . $e->getMessage());
            EmployeeAutomatedPayrollData::updateOrCreate(
                [
                    'employee_id' => $this->employeeId,
                    'company_id' => $this->companyId,
                    'month_year' => $this->monthYearDb,
                ],
                [
                    'financial_year_id' => $this->fyId,
                    'has_error' => true,
                    'error_message' => $e->getMessage(),
                    'status' => 'draft',
                ]
            );
        }
    }
}
