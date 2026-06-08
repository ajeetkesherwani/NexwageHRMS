<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class RunAutomatedPayroll extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'hrms:run-automated-payroll {--force : Force run the command bypassing schedule checks}';

    protected $description = 'Automatically run payroll calculations for configured branches';

    public function handle(\App\Services\Payroll\PayrollService $payrollService)
    {
        $now = \Carbon\Carbon::now();
        $isForce = $this->option('force');

        $companies = \App\Models\Company::whereNotNull('payroll_run_date')
            ->whereNotNull('payroll_run_time')
            ->get();

        foreach ($companies as $company) {
            try {
                $time = $company->payroll_run_time;

                $runTime = strlen($time) === 5
                    ? \Carbon\Carbon::createFromFormat('H:i', $time)
                    : \Carbon\Carbon::createFromFormat('H:i:s', $time);

            } catch (\Exception $e) {
                logger()->error($e->getMessage());
                continue;
            }

            if (!$isForce) {
                // Check if current day matches the configured run date1
                if ($now->format('d') !== str_pad($company->payroll_run_date, 2, '0', STR_PAD_LEFT)) {
                    continue;
                }

                // Check if the current time is past the run time
                if ($now->format('H:i') < $runTime->format('H:i')) {
                    continue;
                }
            }

            // Target Month calculation
            $targetDate = $now->copy();
            if ($company->payroll_run_date_type === 'next_month') {
                $targetDate->subMonth();
            }
            $monthYearDb = $targetDate->format('Y-m'); // 2024-08
            $monthYearPreview = $targetDate->format('F-Y'); // August-2024


            if (!$isForce) {
                // Check if we already ran this month
                if ($company->last_payroll_run_at) {
                    $lastRun = \Carbon\Carbon::parse($company->last_payroll_run_at);
                    if ($lastRun->isSameDay($now)) {
                        dd('already');
                        continue;
                    }
                }
            }

            // Fetch Financial Year
            if ($company->financial_year_id) {
                $fy = \App\Models\FinancialYear::find($company->financial_year_id);
            } else {
                $fy = \App\Models\FinancialYear::where('start_date', '<=', $targetDate->format('Y-m-d'))
                    ->where('end_date', '>=', $targetDate->format('Y-m-d'))
                    ->first();
            }


            if (!$fy) {
                \Illuminate\Support\Facades\Log::error("Automated Payroll Error: No active financial year for company {$company->id}");
                continue;
            }

            // Process Employees
            $employees = \App\Models\Employee::where('company_id', $company->id)
                ->where('is_active', true)
                ->get();

            foreach ($employees as $employee) {
                try {
                    $preview = $payrollService->previewByEmployeeId($employee->id, $monthYearPreview, $company->id);
                    // dd($preview);
                    $esi_employee = $preview['statutory_breakdown']['ESI']['amount'] ?? 0;
                    $esi_employer = $preview['statutory_breakdown']['esi_employer'] ?? ($esi_employee > 0 ? round(($esi_employee / 0.75) * 3.25, 2) : 0);

                    \App\Models\EmployeeAutomatedPayrollData::updateOrCreate(
                        [
                            'employee_id' => $employee->id,
                            'company_id' => $company->id,
                            'month_year' => $monthYearDb,
                        ],
                        [
                            'financial_year_id' => $fy->id,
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

                } catch (\Exception $e) {
                    \Illuminate\Support\Facades\Log::error("Automated Payroll Error for Emp {$employee->id}: " . $e->getMessage());
                    \App\Models\EmployeeAutomatedPayrollData::updateOrCreate(
                        [
                            'employee_id' => $employee->id,
                            'company_id' => $company->id,
                            'month_year' => $monthYearDb,
                        ],
                        [
                            'financial_year_id' => $fy->id,
                            'has_error' => true,
                            'error_message' => $e->getMessage(),
                            'status' => 'draft',
                        ]
                    );
                }
            }

            $company->update(['last_payroll_run_at' => $now]);
        }

        $this->info('Automated payroll checks completed.');
    }
}
